<?php

namespace CarlJanzell\FilamentFeedback\Models;

use CarlJanzell\FilamentFeedback\Concerns\HasReactions;
use CarlJanzell\FilamentFeedback\Enums\FeedbackKind;
use CarlJanzell\FilamentFeedback\Enums\FeedbackMood;
use CarlJanzell\FilamentFeedback\Enums\FeedbackStatus;
use CarlJanzell\FilamentFeedback\Events\ReplyPosted;
use CarlJanzell\FilamentFeedback\FilamentFeedbackPlugin;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string|null $panel
 * @property FeedbackKind $kind
 * @property FeedbackMood|null $mood
 * @property list<string>|null $modules
 * @property string $body
 * @property FeedbackStatus $status
 * @property array<string, mixed>|null $context
 * @property Carbon|null $author_seen_at
 * @property list<array{status: string, at: string}>|null $status_log
 * @property bool|null $fix_confirmed
 * @property list<array{disk: string, path: string}>|null $screenshots
 * @property Carbon $created_at
 */
class FeedbackPost extends Model
{
    use HasReactions;

    protected $table = 'feedback_posts';

    protected $guarded = [];

    protected $attributes = [
        'status' => 'new',
    ];

    protected $casts = [
        'kind' => FeedbackKind::class,
        'mood' => FeedbackMood::class,
        'status' => FeedbackStatus::class,
        'modules' => 'array',
        'context' => 'array',
        'author_seen_at' => 'datetime',
        'status_log' => 'array',
        'fix_confirmed' => 'boolean',
        'screenshots' => 'array',
    ];

    protected static function booted(): void
    {
        // Every status change lands in the log, whoever makes it, so the timeline can't drift.
        static::updating(function (FeedbackPost $post): void {
            if ($post->isDirty('status')) {
                // Done again after a "still broken": ask the author again.
                if ($post->status === FeedbackStatus::Done && ! $post->isDirty('fix_confirmed')) {
                    $post->fix_confirmed = null;
                }

                $post->status_log = [...($post->status_log ?? []), ['status' => $post->status->value, 'at' => now()->toIso8601String()]];
            }
        });

        // Screenshots can show personal records: they go with the post.
        static::deleted(function (FeedbackPost $post): void {
            foreach ($post->screenshots ?? [] as $screenshot) {
                Storage::disk($screenshot['disk'])->delete($screenshot['path']);
            }
        });
    }

    /**
     * Links to this post's screenshots on the current panel, served by its private route.
     *
     * @return list<string>
     */
    public function screenshotUrls(): array
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel?->hasPlugin('feedback')) {
            return [];
        }

        return array_map(
            fn (int $index): string => route("filament.{$panel->getId()}.feedback.screenshot", ['post' => $this->getKey(), 'index' => $index]),
            array_keys($this->screenshots ?? []),
        );
    }

    /**
     * Sent, then each status change, oldest first. A post set back to New reads as reopened.
     *
     * @return list<array{label: string, at: Carbon, status: FeedbackStatus|null}>
     */
    public function timeline(): array
    {
        $steps = [['label' => __('filament-feedback::feedback.timeline.sent'), 'at' => $this->created_at, 'status' => null]];

        foreach ($this->status_log ?? [] as $entry) {
            $status = FeedbackStatus::tryFrom($entry['status']);

            if ($status === null) {
                continue;
            }

            $steps[] = [
                'label' => $status === FeedbackStatus::New ? __('filament-feedback::feedback.timeline.reopened') : $status->getLabel(),
                // The log keeps the offset it was written with; show it in the app's zone like created_at.
                'at' => Carbon::parse($entry['at'])->setTimezone(config('app.timezone')),
                'status' => $status,
            ];
        }

        return $steps;
    }

    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<FeedbackReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(FeedbackReply::class)->oldest()->oldest('id');
    }

    /**
     * @param  Builder<FeedbackPost>  $query
     */
    public function scopeOwnedBy(Builder $query, Model $user): void
    {
        $query->whereMorphedTo('author', $user);
    }

    /**
     * What this triager may read: everything, minus posts for the developers unless the
     * plugin lets them read those (see `developerPosts()`).
     *
     * @param  Builder<FeedbackPost>  $query
     */
    public function scopeVisibleToTeam(Builder $query): void
    {
        $panel = Filament::getCurrentPanel();

        if ($panel?->hasPlugin('feedback') && ! $panel->getPlugin('feedback')->canReadDeveloperPosts()) {
            $query->where('kind', '!=', FeedbackKind::Developers);
        }
    }

    /**
     * Posts with a team reply the author hasn't opened the panel to see yet.
     *
     * @param  Builder<FeedbackPost>  $query
     */
    public function scopeWithUnreadReplies(Builder $query): void
    {
        $query->whereHas('replies', fn (Builder $replies) => $replies
            ->where('is_from_team', true)
            ->whereColumn('feedback_replies.created_at', '>', 'feedback_posts.author_seen_at'));
    }

    /**
     * @return HasMany<FeedbackSuggestion, $this>
     */
    public function suggestions(): HasMany
    {
        return $this->hasMany(FeedbackSuggestion::class);
    }

    /**
     * The suggested reply waiting for a triager. Importing a newer one supersedes it, so there's one at most.
     *
     * @return HasOne<FeedbackSuggestion, $this>
     */
    public function pendingSuggestion(): HasOne
    {
        return $this->hasOne(FeedbackSuggestion::class)->ofMany(['id' => 'max'], fn (Builder $query) => $query->pending());
    }

    /**
     * The newest reply's id, or null before the first one. Uses `withMax('replies', 'id')` when the query loaded it.
     */
    public function latestReplyId(): ?int
    {
        $id = array_key_exists('replies_max_id', $this->attributes)
            ? $this->attributes['replies_max_id']
            : $this->replies()->reorder()->max('id');

        return $id === null ? null : (int) $id;
    }

    public function addReply(Model $author, string $body, bool $fromTeam): FeedbackReply
    {
        $reply = $this->replies()->make(['body' => $body, 'is_from_team' => $fromTeam]);
        $reply->author()->associate($author);
        $reply->save();

        ReplyPosted::dispatch($reply);

        return $reply;
    }

    public function authorName(): string
    {
        return $this->author ? Filament::getUserName($this->author) : __('filament-feedback::feedback.deleted_user');
    }

    /**
     * The sidebar name of the page it was sent from, read off the saved route, so posts written
     * before it was asked for get one too.
     */
    public function pageLabel(): ?string
    {
        return FilamentFeedbackPlugin::pageLabel($this->context['route'] ?? null);
    }
}

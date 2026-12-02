<?php

namespace CarlJanzell\FilamentFeedback\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A "Not now" (one module, until a date) or "Don't ask again" (every module, for good) on the
 * rating card.
 *
 * @property int $id
 * @property string|null $module
 * @property Carbon|null $until
 */
class FeedbackRatingDismissal extends Model
{
    protected $table = 'feedback_rating_dismissals';

    protected $guarded = [];

    protected $casts = [
        'until' => 'datetime',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Whether `$user` has put the card away for `$module` right now.
     */
    public static function covers(Model $user, string $module): bool
    {
        return static::query()
            ->whereMorphedTo('user', $user)
            ->where(fn (Builder $query) => $query->whereNull('module')->orWhere('module', $module))
            ->where(fn (Builder $query) => $query->whereNull('until')->orWhere('until', '>', now()))
            ->exists();
    }

    /**
     * Puts the card away for `$module` for `$days`, or for every module for good when `$module` is null.
     */
    public static function record(Model $user, ?string $module, int $days = 30): void
    {
        static::query()->updateOrCreate(
            ['user_type' => $user->getMorphClass(), 'user_id' => $user->getKey(), 'module' => $module],
            ['until' => $module === null ? null : now()->addDays($days)],
        );
    }
}

<?php

namespace CarlJanzell\FilamentFeedback\Livewire;

use CarlJanzell\FilamentFeedback\Enums\FeedbackKind;
use CarlJanzell\FilamentFeedback\Enums\FeedbackMood;
use CarlJanzell\FilamentFeedback\Events\FeedbackPosted;
use CarlJanzell\FilamentFeedback\FilamentFeedbackPlugin;
use CarlJanzell\FilamentFeedback\Models\FeedbackPost;
use CarlJanzell\FilamentFeedback\Models\FeedbackRatingDismissal;
use CarlJanzell\FilamentFeedback\Support\Compat;
use CarlJanzell\FilamentFeedback\Support\GoogleChatPing;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The floating "Feedback" button and the quick sheet behind it, rendered on every page of a
 * panel by {@see FilamentFeedbackPlugin}. People post here; they follow threads on My feedback.
 */
class FeedbackLauncher extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    public const SCREENSHOT_DIRECTORY = 'feedback-screenshots';

    #[Locked]
    public string $panel;

    /** The page the button was rendered on, kept for context once Livewire takes over the request. */
    #[Locked]
    public string $pageUrl = '';

    #[Locked]
    public ?string $route = null;

    /** The page's module (`moduleFromRoute()`), pre-picked in the sheet. */
    #[Locked]
    public ?string $module = null;

    /** Whether to offer the rating card here: the browser still decides when it shows. */
    #[Locked]
    public bool $asksRating = false;

    public function mount(string $panel): void
    {
        $this->panel = $panel;
        $this->pageUrl = request()->fullUrl();
        $this->route = request()->route()?->getName();
        $this->module = $this->plugin()->resolveModule($this->route, $this->pageUrl);
        $this->asksRating = $this->module !== null
            && $this->plugin()->asksForRatings()
            && ! $this->hasRated($this->module)
            && ! FeedbackRatingDismissal::covers($this->user(), $this->module);
    }

    /**
     * The rating card's "Not now" (this module, 30 days; a tapped face does the same, in case
     * the sheet is closed unsent) and "Don't ask again" (every module, for good).
     */
    public function dismissRating(bool $forGood = false): void
    {
        if (! $this->asksRating) {
            return;
        }

        FeedbackRatingDismissal::record($this->user(), $forGood ? null : $this->module);
        $this->asksRating = false;
    }

    /**
     * The quick sheet: post about this page in a few taps. Threads live on My feedback.
     */
    public function feedbackAction(): Action
    {
        return Action::make('feedback')
            ->label(__('filament-feedback::feedback.sheet.button'))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->badge(fn (): ?int => $this->unreadCount() ?: null)
            ->badgeColor('danger')
            ->extraAttributes(['class' => 'ffb-launcher-button'])
            // CSS anchors this window above the button on wide screens and makes it a bottom sheet on phones.
            ->extraModalWindowAttributes(['class' => 'ffb-sheet'])
            ->modalWidth('md')
            // No modal icon: on Filament 3 it indents the whole form, which squeezes the boxes on phones.
            ->modalHeading(__('filament-feedback::feedback.sheet.heading'))
            ->modalDescription(fn (): string => __('filament-feedback::feedback.sheet.description', ['page' => FilamentFeedbackPlugin::pageLabel($this->route) ?? __('filament-feedback::feedback.sheet.this_page')]))
            // The rating card opens it with `['mood' => …]`, the face that was tapped.
            ->fillForm(fn (array $arguments): array => [
                'kind' => FeedbackKind::Feedback->value,
                'modules' => array_filter([$this->module]),
                'mood' => isset($arguments['mood']) ? FeedbackMood::tryFrom((int) $arguments['mood'])?->value : null,
                'body' => null,
                'screenshots' => [],
            ])
            ->form(fn (): array => $this->formComponents())
            ->modalContent(fn (): ?View => ($unread = $this->unreadCount()) > 0
                ? view('filament-feedback::sheet-notice', ['unread' => $unread, 'url' => FilamentFeedbackPlugin::threadUrl($this->panel)])
                : null)
            ->modalSubmitActionLabel(__('filament-feedback::feedback.sheet.send'))
            ->extraModalFooterActions([
                Action::make('myFeedback')
                    ->label(__('filament-feedback::feedback.sheet.my_feedback'))
                    ->link()
                    ->color('gray')
                    ->url(FilamentFeedbackPlugin::threadUrl($this->panel)),
            ])
            ->action(fn (array $data) => $this->createPost($data));
    }

    /**
     * @return array<int, \Filament\Forms\Components\Component>
     */
    protected function formComponents(): array
    {
        $modules = $this->plugin()->getModules();

        return [
            // Four big boxes, not a row of buttons: each says what it's for. Live, so the
            // fields below follow the choice.
            ViewField::make('kind')
                ->hiddenLabel()
                ->view('filament-feedback::kind-picker')
                ->viewData(['kinds' => $this->plugin()->getKinds()])
                ->in(array_map(fn (FeedbackKind $kind): string => $kind->value, $this->plugin()->getKinds()))
                ->required(),
            // Compact on purpose: the page's module pre-picked, the rest behind a search, and
            // `#Module` in the message adds one too. A wall of chips is too much past a handful.
            ViewField::make('modules')
                ->label(__('filament-feedback::feedback.sheet.modules'))
                ->view('filament-feedback::module-picker')
                ->viewData(['options' => $this->pickerOptions()])
                ->visible($modules !== [])
                ->required(fn ($get): bool => (FeedbackKind::fromState($get('kind'))?->isScored() ?? false)
                    && $this->plugin()->modulesMentionedIn($get('body')) === []),
            ViewField::make('mood')
                ->label(__('filament-feedback::feedback.sheet.mood'))
                ->view('filament-feedback::mood-picker')
                ->in(array_map(fn (FeedbackMood $mood): int => $mood->value, FeedbackMood::cases()))
                ->visible(fn ($get): bool => FeedbackKind::fromState($get('kind'))?->isScored() ?? false)
                ->required(fn ($get): bool => FeedbackKind::fromState($get('kind'))?->isScored() ?? false),
            Textarea::make('body')
                ->placeholder($modules !== [] ? __('filament-feedback::feedback.sheet.body_placeholder') : null)
                ->label(fn ($get): string => __('filament-feedback::feedback.kinds.'.(FeedbackKind::fromState($get('kind')) ?? FeedbackKind::Feedback)->value.'.body'))
                ->rows(4)
                ->maxLength(5000)
                ->required(),
            FileUpload::make('screenshots')
                ->label(__('filament-feedback::feedback.sheet.screenshots'))
                ->helperText(__('filament-feedback::feedback.sheet.screenshots_help'))
                ->multiple()
                ->maxFiles(3)
                ->maxSize(5120)
                // No SVG: it can carry script, and the route serves files inline from the app's origin.
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif'])
                ->disk($this->plugin()->getScreenshotDisk())
                ->directory(static::SCREENSHOT_DIRECTORY)
                ->visibility('private')
                ->panelLayout('grid')
                ->visible($this->plugin()->hasScreenshots()),
            // A button, not a value: the picture it takes lands in the upload above.
            ViewField::make('capture')
                ->hiddenLabel()
                ->view('filament-feedback::capture')
                ->dehydrated(false)
                ->visible($this->plugin()->hasScreenCapture()),
        ];
    }

    /**
     * @param  array{kind: FeedbackKind|string, modules?: list<string>|null, mood?: FeedbackMood|int|string|null, body: string, screenshots?: list<string>|null}  $data
     */
    public function createPost(array $data): void
    {
        $plugin = $this->plugin();
        abort_unless($plugin->showsButton(), 403);
        $kind = FeedbackKind::fromState($data['kind']);
        $mood = $data['mood'] ?? null;
        $mood = $mood instanceof FeedbackMood || blank($mood) ? $mood : FeedbackMood::from((int) $mood);

        $post = new FeedbackPost([
            'panel' => $this->panel,
            'kind' => $kind,
            'mood' => $kind->isScored() ? $mood : null,
            // Only slugs the app offers, whatever the request claims.
            'modules' => array_values(array_unique([
                ...array_intersect((array) ($data['modules'] ?? []), array_keys($plugin->getModules())),
                ...$plugin->modulesMentionedIn($data['body']),
            ])) ?: null,
            'body' => trim($data['body']),
            'context' => array_filter([
                'url' => $this->pageUrl,
                'route' => $this->route,
                'user_agent' => request()->userAgent(),
                'app_version' => config('app.version'),
            ]),
            'screenshots' => $plugin->hasScreenshots() ? $this->screenshots($data['screenshots'] ?? null) : null,
            'author_seen_at' => now(),
        ]);
        $post->author()->associate($this->user());
        $post->save();

        FeedbackPosted::dispatch($post);

        if ($webhook = $plugin->getChatWebhook($kind)) {
            GoogleChatPing::send($webhook, $post, $plugin->getModules());
        }

        $url = FilamentFeedbackPlugin::threadUrl($this->panel, $post->getKey());

        Notification::make()
            ->title(__('filament-feedback::feedback.sheet.sent'))
            ->body(__('filament-feedback::feedback.sheet.sent_body'))
            ->success()
            ->actions($url ? [Compat::notificationAction('follow')->label(__('filament-feedback::feedback.sheet.follow'))->url($url)] : [])
            ->send();
    }

    /**
     * Paths the upload just stored. A tampered request can put any string in the field's state,
     * and Filament passes strings through as already-stored files, so only names the upload
     * itself would write are kept: otherwise the screenshot route could serve other files.
     *
     * @return list<array{disk: string, path: string}>|null
     */
    protected function screenshots(mixed $paths): ?array
    {
        $disk = $this->plugin()->getScreenshotDisk();
        $pattern = '#^'.preg_quote(static::SCREENSHOT_DIRECTORY, '#').'/[\w-]+\.(png|jpe?g|webp|gif)$#i';

        return collect((array) $paths)
            ->filter(fn (mixed $path): bool => is_string($path) && preg_match($pattern, $path) === 1)
            ->take(3)
            ->map(fn (string $path): array => ['disk' => $disk, 'path' => $path])
            ->values()
            ->all() ?: null;
    }

    /**
     * The picker's list: label, the text it's mentioned as, and its icon pre-rendered.
     *
     * @return list<array{slug: string, label: string, mention: string, icon: string}>
     */
    protected function pickerOptions(): array
    {
        $icons = $this->plugin()->getModuleIcons();

        return collect($this->plugin()->getModules())
            ->map(fn (string $label, string $slug): array => [
                'slug' => $slug,
                'label' => $label,
                'mention' => FilamentFeedbackPlugin::mentionText($label),
                'icon' => isset($icons[$slug])
                    ? Blade::render('<x-filament::icon :icon="$icon" class="ffb-icon" />', ['icon' => $icons[$slug]])
                    : '',
            ])
            ->values()
            ->all();
    }

    /**
     * Rated means a post with a mood that tags the module, whatever its status.
     */
    protected function hasRated(string $module): bool
    {
        return FeedbackPost::query()
            ->ownedBy($this->user())
            ->whereNotNull('mood')
            ->pluck('modules')
            ->flatten()
            ->contains($module);
    }

    /**
     * @return array{slug: string, label: string, icon: string|\BackedEnum|Htmlable|null, after: int, key: string}|null
     */
    protected function ratingCard(): ?array
    {
        if (! $this->asksRating) {
            return null;
        }

        $plugin = $this->plugin();
        $user = $this->user();

        return [
            'slug' => $this->module,
            'label' => $plugin->getModules()[$this->module],
            'icon' => $plugin->getModuleIcons()[$this->module] ?? null,
            'after' => $plugin->getRatingPromptVisits(),
            // Visits and the once-a-day pause are counted per browser; the answers live in the database.
            'key' => 'ffb-rate:'.$user->getMorphClass().':'.$user->getKey(),
        ];
    }

    public function unreadCount(): int
    {
        return FeedbackPost::query()->ownedBy($this->user())->withUnreadReplies()->count();
    }

    protected function plugin(): FilamentFeedbackPlugin
    {
        /** @var FilamentFeedbackPlugin */
        return Filament::getPanel($this->panel)->getPlugin('feedback');
    }

    protected function user(): Model
    {
        // The panel's own guard: on a Livewire update request no panel is "current".
        /** @var Model */
        return Filament::getPanel($this->panel)->auth()->user();
    }

    public function render(): View
    {
        return view('filament-feedback::launcher', [
            'launcherAttributes' => $this->plugin()->getLauncherAttributes(),
            'rating' => $this->ratingCard(),
        ]);
    }
}

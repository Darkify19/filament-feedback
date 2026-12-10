<a href="{{ $url }}" class="ffb-notice" style="--ffb-accent: {{ \CarlJanzell\FilamentFeedback\Support\Compat::color('primary') }}">
    <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="ffb-icon" />
    <span><strong>{{ trans_choice('filament-feedback::feedback.sheet.unread', $unread) }}</strong> {{ __('filament-feedback::feedback.sheet.unread_link') }}</span>
    <x-filament::icon icon="heroicon-m-arrow-right" class="ffb-icon" />
</a>

<ol class="ffb-timeline" aria-label="{{ __('filament-feedback::feedback.timeline.label') }}">
    @foreach ($post->timeline() as $step)
        <li>
            <span class="ffb-timeline-dot"></span>
            <span class="ffb-timeline-label">{{ $step['label'] }}</span>
            <time datetime="{{ $step['at']->toIso8601String() }}" title="{{ $step['at']->isoFormat('LLLL') }}">{{ $step['at']->translatedFormat(__('filament-feedback::feedback.timeline.date_format')) }}</time>
        </li>
    @endforeach
</ol>

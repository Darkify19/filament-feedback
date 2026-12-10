@php
    use CarlJanzell\FilamentFeedback\Enums\FeedbackMood;
    use CarlJanzell\FilamentFeedback\Support\Compat;

    $moods = FeedbackMood::cases();
@endphp

<x-filament::section
    icon="heroicon-o-chart-bar-square"
    :heading="__('filament-feedback::feedback.board.heading')"
    :description="__('filament-feedback::feedback.board.description')"
    collapsible
>
    <div class="ffb-board-bar">
        <label for="ffb-board-since">{{ __('filament-feedback::feedback.board.showing') }}</label>
        <x-filament::input.wrapper class="ffb-board-since">
            <x-filament::input.select id="ffb-board-since" wire:model.live="boardSince">
                @foreach ($periods as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    @if ($board === [])
        <p class="ffb-muted">{{ $this->boardSince === '' ? __('filament-feedback::feedback.board.empty') : __('filament-feedback::feedback.board.empty_period') }}</p>
    @else
        <div class="ffb-board-scroll">
            <table class="ffb-board" style="--ffb-success: {{ Compat::color('success', 600) }}; --ffb-danger: {{ Compat::color('danger', 600) }}">
                <thead>
                    <tr>
                        <th scope="col">{{ __('filament-feedback::feedback.board.module') }}</th>
                        @foreach ($moods as $mood)
                            <th scope="col" class="ffb-num">{{ $mood->getLabel() }}</th>
                        @endforeach
                        <th scope="col" class="ffb-num">{{ __('filament-feedback::feedback.board.posts') }}</th>
                        <th scope="col" class="ffb-num" title="{{ __('filament-feedback::feedback.board.average_help') }}">{{ __('filament-feedback::feedback.board.average') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($board as $row)
                        <tr>
                            <th scope="row">{{ $row['label'] }}</th>
                            @foreach ($moods as $mood)
                                @php
                                    $count = $row['counts'][$mood->value];
                                    $share = (int) round($count / $row['total'] * 55);
                                @endphp
                                <td
                                    class="ffb-num ffb-cell"
                                    style="--ffb-cell: {{ $count ? 'color-mix(in srgb, '.Compat::color($mood->getColor()).' '.$share.'%, transparent)' : 'transparent' }}"
                                >{{ $count ?: '·' }}</td>
                            @endforeach
                            <td class="ffb-num ffb-strong">{{ $row['total'] }}</td>
                            <td @class([
                                'ffb-num ffb-strong',
                                'ffb-up' => $row['average'] > 0,
                                'ffb-down' => $row['average'] < 0,
                            ])>{{ $row['average'] > 0 ? '+' : '' }}{{ number_format($row['average'], 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>

@php
    use CarlJanzell\FilamentFeedback\Enums\FeedbackMood;
    use CarlJanzell\FilamentFeedback\FeedbackServiceProvider;
    use CarlJanzell\FilamentFeedback\Support\Compat;
    use Filament\Support\Facades\FilamentAsset;
@endphp

{{--
    Motion (resources/js/motion.js, on anime.js) loads once per page and only when the viewer
    allows motion. Everything works the same, unanimated, if it never loads.
--}}
<div
    class="ffb-root"
    data-anime-src="{{ FilamentAsset::getScriptSrc('anime', FeedbackServiceProvider::PACKAGE) }}"
    data-motion-src="{{ FilamentAsset::getScriptSrc('motion', FeedbackServiceProvider::PACKAGE) }}"
    x-data
    x-init="
        window.ffbMotion ??= matchMedia('(prefers-reduced-motion: reduce)').matches
            ? Promise.resolve(null)
            : Promise.all([import($el.dataset.animeSrc), import($el.dataset.motionSrc)])
                .then(([anime, motion]) => motion.default(anime), () => null)
        window.ffbMotion.then((motion) => motion?.start())
    "
    x-on:ffb-open-sheet.window="$wire.mountAction('feedback')"
>
    {{-- Attributes go through a bag: a Blade @if/@foreach inside a tag gets Livewire's block markers injected. --}}
    <div
        {{ (new \Illuminate\View\ComponentAttributeBag($launcherAttributes))->class('ffb-launcher') }}
        x-data
        x-init="if (location.hash === '#feedback') { history.replaceState(null, '', location.pathname + location.search); $wire.mountAction('feedback') }"
    >
        {{--
            The rating card (ratingPrompts()): the server offers it only for a module this person
            hasn't rated or put away; the browser counts visits and keeps it to once a day. A face
            opens the sheet and then focuses the message box, once the modal's focus trap has run
            (it looks for [autofocus] only once, before the sheet's form exists).
        --}}
        @if ($rating)
            <section
                class="ffb-rate"
                style="--ffb-accent: {{ Compat::color('primary', 600) }}"
                aria-labelledby="ffb-rate-title"
                x-cloak
                x-show="open"
                x-transition:enter="ffb-t"
                x-transition:enter-start="ffb-t-out"
                x-transition:enter-end="ffb-t-in"
                x-transition:leave="ffb-t"
                x-transition:leave-start="ffb-t-in"
                x-transition:leave-end="ffb-t-out"
                x-on:keydown.escape="later()"
                x-data="{
                    open: false,
                    key: @js($rating['key']),
                    slug: @js($rating['slug']),
                    read() { try { return JSON.parse(localStorage.getItem(this.key)) ?? {} } catch { return {} } },
                    write(state) { try { localStorage.setItem(this.key, JSON.stringify(state)) } catch {} },
                    later() { this.open = false; this.$wire.dismissRating() },
                    never() { this.open = false; this.$wire.dismissRating(true) },
                    rate(mood) {
                        this.later()
                        this.$wire.mountAction('feedback', { mood }).then(() => setTimeout(() => document.querySelector('.ffb-sheet textarea')?.focus(), 150))
                    },
                }"
                x-init="
                    const state = read()
                    const visits = (state.visits ??= {})[slug] = (state.visits[slug] ?? 0) + 1
                    write(state)
                    if (visits >= {{ $rating['after'] }} && Date.now() - (state.shown ?? 0) > 864e5) {
                        setTimeout(() => { if ($el.isConnected) { write({ ...read(), shown: Date.now() }); open = true } }, 2500)
                    }
                "
            >
                <div class="ffb-rate-head">
                    @if ($rating['icon'])
                        <span class="ffb-rate-icon"><x-filament::icon :icon="$rating['icon']" class="ffb-icon" /></span>
                    @endif
                    <div>
                        <p id="ffb-rate-title" class="ffb-rate-title">{{ __('filament-feedback::feedback.rating.title', ['module' => $rating['label']]) }}</p>
                        <p class="ffb-rate-hint">{{ __('filament-feedback::feedback.rating.hint') }}</p>
                    </div>
                </div>

                <div class="ffb-moods">
                    @foreach (FeedbackMood::cases() as $mood)
                        <button
                            type="button"
                            class="ffb-mood"
                            style="--ffb-tone: {{ Compat::color($mood->getColor(), 600) }}"
                            x-on:click="rate(@js($mood->value))"
                        >
                            <x-filament::icon :icon="$mood->getIcon()" class="ffb-icon ffb-mood-icon" />
                            <span>{{ $mood->getLabel() }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="ffb-rate-foot">
                    <button type="button" x-on:click="later()">{{ __('filament-feedback::feedback.rating.later') }}</button>
                    <button type="button" x-on:click="never()">{{ __('filament-feedback::feedback.rating.never') }}</button>
                </div>
            </section>
        @endif

        {{ $this->feedbackAction }}
    </div>

    {{-- Outside the floating wrapper, so an app hiding its floating buttons doesn't hide the sheet too. --}}
    <x-filament-actions::modals />
</div>

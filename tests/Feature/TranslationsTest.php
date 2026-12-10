<?php

use CarlJanzell\FilamentFeedback\Enums\FeedbackKind;
use CarlJanzell\FilamentFeedback\Enums\FeedbackMood;
use CarlJanzell\FilamentFeedback\Enums\FeedbackStatus;
use CarlJanzell\FilamentFeedback\Livewire\FeedbackLauncher;
use CarlJanzell\FilamentFeedback\Pages\FeedbackInbox;
use CarlJanzell\FilamentFeedback\Pages\MyFeedback;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

it('has every key and placeholder of the English copy in each other language', function (): void {
    $lang = __DIR__.'/../../lang';
    $english = Arr::dot(require "{$lang}/en/feedback.php");
    $placeholders = function (string $line): array {
        // ":counth" is :count and an h.
        preg_match_all('/:(?:count|[a-z_]+)/', $line, $found);

        return collect($found[0])->unique()->sort()->values()->all();
    };

    foreach (File::directories($lang) as $directory) {
        $lines = Arr::dot(require "{$directory}/feedback.php");

        expect(array_keys($lines))->toBe(array_keys($english), basename($directory));

        foreach ($lines as $key => $line) {
            expect($placeholders($line))->toBe($placeholders($english[$key]), basename($directory).": {$key}")
                ->and(substr_count($line, '|'))->toBe(substr_count($english[$key], '|'), basename($directory).": {$key}");
        }
    }
});

it('leaves no key untranslated on screen', function (): void {
    $ana = person();
    $hr = person('Hr', admin: true);
    $post = post($ana, ['status' => 'done']);
    $post->addReply($hr, 'Fixed in the next release.', fromTeam: true);

    signIn($ana);
    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])->mountAction('feedback')->assertDontSee('filament-feedback::');
    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)->assertDontSee('filament-feedback::');

    signIn($hr);
    Livewire::test(FeedbackInbox::class)->mountTableAction('open', $post)->assertDontSee('filament-feedback::');
});

it('speaks German when the app does', function (): void {
    app()->setLocale('de');

    $ana = person();
    $post = post($ana, ['status' => 'done']);

    expect(FeedbackKind::Question->getLabel())->toBe('Frage stellen')
        ->and(FeedbackMood::LoveIt->getLabel())->toBe('Begeistert')
        ->and(FeedbackStatus::Done->getLabel())->toBe('Erledigt')
        ->and(trans_choice('filament-feedback::feedback.suggestions.send_all_heading', 2))->toBe('2 Antwortvorschläge senden?');

    signIn($ana);

    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->assertSee('Ist es für Sie damit behoben?')
        ->assertSee('zum Senden')
        ->assertDontSee('Did it fix it for you?');

    signIn(person('Hr', admin: true));

    Livewire::test(FeedbackInbox::class)
        ->assertSee('So kommt es an')
        ->assertSee('Stimmung');
});

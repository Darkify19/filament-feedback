<?php

use CarlJanzell\FilamentFeedback\Enums\FeedbackMood;
use CarlJanzell\FilamentFeedback\Enums\FeedbackStatus;
use CarlJanzell\FilamentFeedback\Enums\Reaction;
use CarlJanzell\FilamentFeedback\FilamentFeedbackPlugin;
use CarlJanzell\FilamentFeedback\Livewire\FeedbackLauncher;
use CarlJanzell\FilamentFeedback\Models\FeedbackPost;
use CarlJanzell\FilamentFeedback\Pages\FeedbackInbox;
use CarlJanzell\FilamentFeedback\Pages\MyFeedback;
use CarlJanzell\FilamentFeedback\Support\GoogleChatPing;
use CarlJanzell\FilamentFeedback\Widgets\FeedbackStats;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('saves a post with its modules, mood and the page it came from', function (): void {
    $ana = signIn(person());

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: [
            'kind' => 'feedback',
            'modules' => ['dtr'],
            'mood' => '-2',
            'body' => '  The new DTR layout hides my undertime.  ',
        ])
        ->assertHasNoActionErrors();

    $post = FeedbackPost::sole();

    expect($post->author->is($ana))->toBeTrue()
        ->and($post->modules)->toBe(['dtr'])
        ->and($post->mood)->toBe(FeedbackMood::Angry)
        ->and($post->status)->toBe(FeedbackStatus::New)
        ->and($post->body)->toBe('The new DTR layout hides my undertime.')
        ->and($post->context)->toHaveKey('url');
});

it('never stores a module the app does not offer', function (): void {
    signIn(person());

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: ['kind' => 'feedback', 'modules' => ['dtr', 'payroll'], 'mood' => '1', 'body' => 'Hi']);

    // Filament 4+ rejects the post outright; Filament 3 doesn't validate each item, so the launcher drops it.
    expect(FeedbackPost::first()?->modules ?? ['dtr'])->toBe(['dtr']);
});

it('asks for a module and a mood on feedback, but not on a question', function (): void {
    signIn(person());

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: ['kind' => 'feedback', 'modules' => [], 'mood' => null, 'body' => 'Hmm'])
        ->assertHasActionErrors(['modules' => 'required', 'mood' => 'required']);

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: ['kind' => 'question', 'modules' => [], 'mood' => null, 'body' => 'Where is my leave balance?'])
        ->assertHasNoActionErrors();

    expect(FeedbackPost::sole()->mood)->toBeNull();
});

it('tags modules mentioned with # in the message, and counts them as picked', function (): void {
    signIn(person());

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: ['kind' => 'feedback', 'modules' => [], 'mood' => '0', 'body' => 'Filing #leave from the #Dtr page. Not #payroll, and &#039; is no tag.'])
        ->assertHasNoActionErrors();

    expect(FeedbackPost::sole()->modules)->toBe(['leave', 'dtr'])
        ->and(FilamentFeedbackPlugin::mentionText('Break Room'))->toBe('BreakRoom');
});

it('turns web links in a message into links that open in a new tab', function (): void {
    $ana = person();
    $post = post($ana);
    $post->addReply(person('Hr', admin: true), "Request it here: https://tks.test/vpn-request?x=1&y=2.\nGuide: https://tks.test/guides#leave, not javascript:alert(1) or \"https://evil.test/\"onmouseover=\"x\"", fromTeam: true);

    signIn($ana);
    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->assertSeeHtml('<a class="ffb-link" href="https://tks.test/vpn-request?x=1&amp;y=2" target="_blank" rel="noopener noreferrer">https://tks.test/vpn-request?x=1&amp;y=2</a>.')
        ->assertSeeHtml('href="https://tks.test/guides#leave"')
        ->assertDontSeeHtml('<span class="ffb-mention">#leave</span>')
        ->assertSeeHtml('href="https://evil.test/"')
        ->assertDontSeeHtml('onmouseover="x"')
        ->assertDontSeeHtml('href="javascript');
});

it('lets the author reply only on their own posts, and reopens the post', function (): void {
    $ana = person();
    $ben = person('Ben');
    $anasPost = post($ana, ['status' => 'done']);
    $bensPost = post($ben);

    signIn($ana);

    Livewire::withQueryParams(['post' => $anasPost->id])->test(MyFeedback::class)
        ->set('draft', 'Still broken for me.')
        ->call('reply')
        ->assertHasNoErrors();

    expect($anasPost->replies()->sole()->is_from_team)->toBeFalse()
        ->and($anasPost->fresh()->status)->toBe(FeedbackStatus::New);

    // Someone else's post id falls back to the viewer's own newest thread.
    Livewire::withQueryParams(['post' => $bensPost->id])->test(MyFeedback::class)
        ->assertSet('post', $anasPost->id);

    expect($bensPost->replies()->count())->toBe(0);
});

it('keeps the inbox to triagers', function (): void {
    signIn(person());
    expect(FeedbackInbox::canAccess())->toBeFalse();

    signIn(person('Hr', admin: true));
    expect(FeedbackInbox::canAccess())->toBeTrue();
});

it('sends a team reply to the author, who sees it as unread until they open the thread', function (): void {
    $ana = person();
    $post = post($ana);

    signIn(person('Hr', admin: true));
    $this->travel(1)->minute();

    Livewire::test(FeedbackInbox::class)
        ->callTableAction('open', $post, data: ['reply' => 'Fixed in the next release.', 'status' => 'planned'])
        ->assertHasNoTableActionErrors();

    expect($post->fresh()->status)->toBe(FeedbackStatus::Planned)
        ->and($post->replies()->sole()->is_from_team)->toBeTrue()
        ->and($ana->notifications()->count())->toBe(1)
        ->and(json_encode($ana->notifications()->sole()->data))->toContain('my-feedback?post='.$post->id);

    signIn($ana);

    $launcher = Livewire::test(FeedbackLauncher::class, ['panel' => 'testing']);
    expect($launcher->instance()->unreadCount())->toBe(1);

    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->assertSee('Fixed in the next release.');

    expect($launcher->instance()->unreadCount())->toBe(0);
});

it('logs every status change for the timeline', function (): void {
    $post = post(person());

    $post->update(['status' => 'seen']);
    $post->update(['status' => 'done']);
    $post->update(['status' => 'new']);

    expect(array_column($post->fresh()->timeline(), 'label'))->toBe(['Sent', 'Seen', 'Done', 'Reopened']);
});

it('shows timeline steps in the app timezone, whatever zone they were logged in', function (): void {
    config(['app.timezone' => 'Asia/Manila']);
    $post = post(person());
    $post->forceFill(['status_log' => [['status' => 'seen', 'at' => '2026-11-10T06:43:00+00:00']]])->saveQuietly();

    expect($post->fresh()->timeline()[1]['at']->format('M j, g:i A'))->toBe('Nov 10, 2:43 PM');
});

it('asks the author whether a done post is fixed, and reopens it on a no', function (): void {
    $ana = person();
    $post = post($ana, ['status' => 'done']);

    signIn($ana);

    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->assertSee('Did it fix it for you?')
        ->call('confirmFix', false);

    $post->refresh();
    expect($post->status)->toBe(FeedbackStatus::New)
        ->and($post->fix_confirmed)->toBeFalse()
        ->and($post->replies()->sole()->body)->toContain('still isn');

    // Done again: ask again.
    $post->update(['status' => 'done']);
    expect($post->fresh()->fix_confirmed)->toBeNull();
});

it('toggles reactions on the other side\'s messages only', function (): void {
    $ana = person();
    $hr = person('Hr', admin: true);
    $post = post($ana);
    $reply = $post->addReply($hr, 'On it.', fromTeam: true);

    signIn($ana);

    $page = Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->call('react', 'reply', $reply->id, 'thanks');
    expect($reply->reactions()->sole()->reaction)->toBe(Reaction::Thanks);

    $page->call('react', 'reply', $reply->id, 'thanks');
    expect($reply->reactions()->count())->toBe(0);

    $page->call('react', 'post', $post->id, 'seen')->assertNotFound();

    signIn($hr);
    Livewire::test(FeedbackInbox::class)->call('react', 'post', $post->id, 'seen');

    expect($post->fresh()->load('reactions')->reactionSummary($ana)[2])->toMatchArray(['count' => 1, 'mine' => false]);
});

it('sends a note to the developers without a module or mood, and keeps it from other triagers when asked', function (): void {
    $ana = signIn(person());

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: ['kind' => 'developers', 'modules' => [], 'mood' => null, 'body' => 'The export could stream instead of buffering.'])
        ->assertHasNoActionErrors();

    $note = FeedbackPost::sole();
    expect($note->kind->value)->toBe('developers')->and($note->mood)->toBeNull();

    $plugin = FilamentFeedbackPlugin::get()->chatWebhook('https://chat.example/hr')
        ->developerPosts(canRead: fn (): bool => auth()->user()?->name === 'Dev', chatWebhook: 'https://chat.example/dev');

    expect($plugin->getChatWebhook($note->kind))->toBe('https://chat.example/dev')
        ->and($plugin->getChatWebhook())->toBe('https://chat.example/hr');

    signIn(person('Hr', admin: true));
    Livewire::test(FeedbackInbox::class)->assertCanNotSeeTableRecords([$note]);

    signIn(person('Dev', admin: true));
    Livewire::test(FeedbackInbox::class)->assertCanSeeTableRecords([$note]);

    $plugin->developerPosts(false);
    expect(array_map(fn ($kind) => $kind->value, $plugin->getKinds()))->toBe(['feedback', 'question', 'problem']);
});

it('lets the team unsend its own replies, and authors only when allowed', function (): void {
    $ana = person();
    $hr = person('Hr', admin: true);
    $post = post($ana);
    $teamReply = $post->addReply($hr, 'Wrong thread, sorry.', fromTeam: true);
    $anasReply = $post->addReply($ana, 'Oops, typo.', fromTeam: false);

    signIn($hr);
    Livewire::test(FeedbackInbox::class)->call('unsend', $anasReply->id)->assertForbidden();
    Livewire::test(FeedbackInbox::class)->call('unsend', $teamReply->id);

    expect($teamReply->fresh()->isUnsent())->toBeTrue()
        ->and($teamReply->fresh()->body)->toBe('');

    signIn($ana);
    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->assertSee('Hr unsent a message')
        ->call('unsend', $anasReply->id)
        ->assertForbidden();

    FilamentFeedbackPlugin::get()->allowUnsend(authors: true);
    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->call('unsend', $anasReply->id)
        ->assertSee('You unsent a message');

    expect($anasReply->fresh()->isUnsent())->toBeTrue();
});

it('sums up the last 30 days for the team', function (): void {
    $ana = person();
    $hr = person('Hr', admin: true);
    $answered = post($ana, ['mood' => 2]);
    post($ana, ['mood' => -1, 'status' => 'done', 'fix_confirmed' => true]);
    post($ana, ['mood' => -2, 'created_at' => now()->subDays(40)]);

    $this->travel(3)->hours();
    $answered->addReply($hr, 'On it.', fromTeam: true);

    signIn($hr);

    Livewire::test(FeedbackStats::class)
        ->assertSee('Posts, last 30 days')
        ->assertSee('3h')
        ->assertSee('1 confirmed fixed')
        ->assertSee('+0.5')
        ->assertSee('+2.5 vs the 30 days before');
});

it('gives modules an icon, borrowing the navigation icon of the page they map to', function (): void {
    signIn(person());

    expect(FilamentFeedbackPlugin::get()->getModules())->toBe(['dtr' => 'DTR', 'leave' => 'Leave'])
        ->and(FilamentFeedbackPlugin::get()->getModuleIcons())->toBe(['leave' => 'heroicon-o-sun', 'dtr' => 'heroicon-o-calendar-days']);
});

it('tallies moods per module on the board', function (): void {
    $ana = person();
    post($ana, ['mood' => 2, 'modules' => ['dtr', 'leave']]);
    post($ana, ['mood' => -2, 'modules' => ['dtr']]);
    post($ana, ['kind' => 'question', 'mood' => null, 'modules' => ['leave']]);

    signIn(person('Hr', admin: true));

    $board = collect(Livewire::test(FeedbackInbox::class)->instance()->getBoard())->keyBy('slug');

    expect($board['dtr']['total'])->toBe(2)
        ->and($board['dtr']['average'])->toBe(0.0)
        ->and($board['leave']['total'])->toBe(1)
        ->and($board['leave']['label'])->toBe('Leave');
});

it('writes a Chat ping with the kind, modules and mood', function (): void {
    $post = post(person(), ['mood' => -1, 'modules' => ['dtr', 'leave']]);

    expect(GoogleChatPing::text($post, ['dtr' => 'DTR', 'leave' => 'Leave']))
        ->toStartWith('*Feedback* from Ana · DTR, Leave · Frustrated')
        ->toContain('> The DTR page is confusing.');
});

it('names the page a post came from by its sidebar label, beside its broader module', function (): void {
    expect(FilamentFeedbackPlugin::pageLabel('filament.testing.pages.leave'))->toBe('Leave')
        ->and(FilamentFeedbackPlugin::pageLabel('filament.testing.pages.renamed-since'))->toBeNull()
        ->and(FilamentFeedbackPlugin::pageLabel(null))->toBeNull();

    $ana = signIn(person());
    $post = post($ana, ['context' => ['url' => 'http://localhost/testing/leave?tab=2', 'route' => 'filament.testing.pages.leave']]);

    Livewire::withQueryParams(['post' => $post->id])->test(MyFeedback::class)
        ->assertSeeHtml('class="ffb-link">Leave</a>');

    expect(GoogleChatPing::text($post, ['dtr' => 'DTR']))->toStartWith('*Feedback* from Ana · DTR · on Leave · Frustrated');
});

it('hands View as the author and a same-host page, to triagers only', function (): void {
    $ana = person();
    $hr = person('Hr', admin: true);
    $local = post($ana, ['context' => ['url' => 'http://localhost/testing/leave?tab=2']]);
    $foreign = post($ana, ['context' => ['url' => 'https://evil.example/phish']]);
    $gone = post($ana, ['context' => ['url' => 'http://localhost/testing/renamed-since']]);
    $calls = [];
    FilamentFeedbackPlugin::get()->impersonateUsing(function ($author, $post, $url, $guard) use (&$calls) {
        $calls[] = [$author->getKey(), $post->getKey(), $url, $guard];

        return redirect($url ?? '/');
    });

    signIn($hr);
    Livewire::test(FeedbackInbox::class)->call('impersonate', $local->id)->assertRedirect('http://localhost/testing/leave?tab=2');
    Livewire::test(FeedbackInbox::class)->call('impersonate', $foreign->id);
    Livewire::test(FeedbackInbox::class)->call('impersonate', $gone->id);

    expect($calls)->toBe([
        [$ana->id, $local->id, 'http://localhost/testing/leave?tab=2', 'web'],
        [$ana->id, $foreign->id, null, 'web'],
        [$ana->id, $gone->id, null, 'web'],
    ]);

    FilamentFeedbackPlugin::get()->impersonateUsing(fn () => true, can: fn ($author) => $author->isNot($ana));
    Livewire::test(FeedbackInbox::class)->call('impersonate', $local->id)->assertForbidden();

    // Not a triager: no button, and the inbox itself won't mount.
    signIn($ana);
    FilamentFeedbackPlugin::get()->impersonateUsing(fn () => true);
    expect(FilamentFeedbackPlugin::get()->canImpersonate($hr))->toBeFalse();
});

it('hides the button behind a closure, e.g. while impersonating, and refuses posts then', function (): void {
    signIn(person());
    $plugin = FilamentFeedbackPlugin::get()->button(fn (): bool => false);

    expect($plugin->hasButton())->toBeTrue()
        ->and($plugin->showsButton())->toBeFalse();

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->call('createPost', ['kind' => 'question', 'body' => 'Posted as someone else?'])
        ->assertForbidden();

    expect(FeedbackPost::count())->toBe(0);
});

it('attaches screenshots privately, for the author and the team only, and drops paths it did not upload', function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('secret.txt', 'not yours');
    $ana = signIn(person());

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->callAction('feedback', data: [
            'kind' => 'problem',
            'body' => 'The DTR page cuts off.',
            'screenshots' => [UploadedFile::fake()->image('dtr.png')],
        ])
        ->assertHasNoActionErrors();

    $post = FeedbackPost::sole();
    $path = $post->screenshots[0]['path'];
    Storage::disk('local')->assertExists($path);
    expect($post->screenshots)->toHaveCount(1)
        ->and($path)->toStartWith('feedback-screenshots/');

    // A tampered state naming another file is ignored.
    $launcher = new FeedbackLauncher;
    $launcher->panel = 'testing';
    expect((fn () => $this->screenshots(['secret.txt', 'feedback-screenshots/../secret.txt', $path]))->call($launcher))
        ->toBe([['disk' => 'local', 'path' => $path]]);

    $url = "/testing/feedback-screenshots/{$post->getKey()}/0";
    $this->get($url)->assertOk();

    signIn(person('Cy'));
    $this->get($url)->assertForbidden();

    signIn(person('Hr', admin: true));
    $this->get($url)->assertOk();
    $this->get("/testing/feedback-screenshots/{$post->getKey()}/1")->assertNotFound();

    $post->delete();
    Storage::disk('local')->assertMissing($path);
});

it('asks for a rating of the page\'s module until the person has rated it, and opens the sheet with the face they tapped', function (): void {
    $ana = signIn(person());
    $plugin = FilamentFeedbackPlugin::get()->moduleFromRoute(fn (): string => 'leave');

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])->assertDontSee('How is Leave working for you?');

    $plugin->ratingPrompts();
    post($ana, ['kind' => 'question', 'mood' => null, 'modules' => ['leave']]);
    post($ana, ['mood' => 1, 'modules' => ['dtr']]);

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])
        ->assertSee('How is Leave working for you?')
        ->callAction('feedback', data: ['body' => 'Filing is quick now.'], arguments: ['mood' => '2'])
        ->assertHasNoActionErrors();

    expect(FeedbackPost::latest('id')->first())
        ->modules->toBe(['leave'])
        ->mood->toBe(FeedbackMood::LoveIt);

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])->assertDontSee('How is Leave working for you?');
});

it('puts the rating card away per person: one module for 30 days, or every module for good', function (): void {
    signIn(person());
    $module = 'leave';
    $plugin = FilamentFeedbackPlugin::get()->ratingPrompts()->moduleFromRoute(function () use (&$module): string {
        return $module;
    });
    $card = fn (): bool => Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])->get('asksRating');

    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])->call('dismissRating');
    expect($card())->toBeFalse();

    $this->travel(31)->days();
    expect($card())->toBeTrue();

    $module = 'dtr';
    Livewire::test(FeedbackLauncher::class, ['panel' => 'testing'])->call('dismissRating', true);
    $module = 'leave';
    expect($card())->toBeFalse()
        ->and($plugin->asksForRatings())->toBeTrue();
});

it('narrows the board to a period or a release, and ignores dates the app does not offer', function (): void {
    $ana = person();
    $this->travelTo('2026-10-01 09:00');
    post($ana, ['mood' => -2, 'modules' => ['dtr']]);
    $this->travelTo('2026-11-20 09:00');
    post($ana, ['mood' => 2, 'modules' => ['dtr']]);
    FilamentFeedbackPlugin::get()->releases(['v2.0' => '2026-11-13', 'v1.0' => now()->setDate(2026, 9, 1)]);

    signIn(person('Hr', admin: true));
    $inbox = Livewire::test(FeedbackInbox::class);
    $total = fn (string $since): int => $inbox->set('boardSince', $since)->instance()->getBoard()[0]['total'] ?? 0;

    expect($inbox->instance()->getBoardPeriods())->toMatchArray(['2026-11-13' => 'Since v2.0', '2026-09-01' => 'Since v1.0'])
        ->and($total(''))->toBe(2)
        ->and($total('30d'))->toBe(1)
        ->and($total('2026-11-13'))->toBe(1)
        ->and($total('2026-09-01'))->toBe(2)
        ->and($total('2026-11-19'))->toBe(2);
});

it('hides a sidebar entry for everyone or per person, and leaves the page reachable', function (): void {
    $plugin = FilamentFeedbackPlugin::get();
    $ana = signIn(person());

    expect(MyFeedback::shouldRegisterNavigation())->toBeTrue()
        ->and(FeedbackInbox::shouldRegisterNavigation())->toBeTrue();

    $plugin->myFeedbackNavigation(false)->inboxNavigation(false);

    expect(MyFeedback::shouldRegisterNavigation())->toBeFalse()
        ->and(FeedbackInbox::shouldRegisterNavigation())->toBeFalse()
        ->and(MyFeedback::canAccess())->toBeTrue();
    $this->get(MyFeedback::getUrl())->assertOk();

    $plugin->myFeedbackNavigation(fn (): bool => auth()->user()->is_admin);

    expect(MyFeedback::shouldRegisterNavigation())->toBeFalse();

    signIn(person('Hr', admin: true));

    expect(MyFeedback::shouldRegisterNavigation())->toBeTrue();
    $this->get(FeedbackInbox::getUrl())->assertOk();

    $plugin->myFeedbackNavigation()->inboxNavigation();
});

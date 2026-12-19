<?php

declare(strict_types=1);

use App\Domain\Auth\Models\MagicLoginToken;
use App\Domain\Auth\Notifications\MagicLoginLinkNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class)->group('auth');

it('returns a uniform 202 for an eligible user and sends the link', function (): void {
    Notification::fake();
    $user = eligibleOwner('owner@salon.co.ke');

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => 'owner@salon.co.ke'])
        ->assertStatus(202)
        ->assertJsonPath('message', 'If the email exists and is active, a link was sent.');

    expect(MagicLoginToken::query()->where('email', 'owner@salon.co.ke')->count())->toBe(1);
    Notification::assertSentTo($user, MagicLoginLinkNotification::class);
});

it('drops unsafe return destinations without invalidating the login', function (mixed $destination): void {
    Notification::fake();
    $user = eligibleOwner('owner@salon.co.ke');

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', [
        'email' => $user->email,
        'redirect' => $destination,
    ])->assertStatus(202);

    expect(MagicLoginToken::query()->firstOrFail()->redirect_path)->toBeNull();
    $notification = Notification::sent($user, MagicLoginLinkNotification::class)->sole();
    $url = $notification->toMail($user)->actionUrl;
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link/verify', ['token' => $query['token']])
        ->assertOk()
        ->assertJsonPath('meta.redirect_path', '/dashboard');
})->with([
    'absolute' => ['https://evil.tld'],
    'protocol relative' => ['//evil.tld'],
    'encoded slash' => ['/%2fevil.tld'],
    'double encoding' => ['/%252Fevil.tld'],
    'backslash' => ['/\\evil.tld'],
    'encoded control' => ['/dashboard%0D%0A'],
    'dot segment' => ['/subscription/../dashboard'],
    'unknown' => ['/unknown-page'],
    'wrong account' => ['/billing/settings'],
    'auth loop' => ['/auth/verify'],
    'api' => ['/api/v1/me'],
    'nested redirect' => ['/dashboard?return_to=https://evil.tld'],
    'duplicate query' => ['/dashboard?page=1&page=2'],
    'trailing whitespace' => ['/dashboard '],
    'fragment' => ['/dashboard#summary'],
    'malformed percent' => ['/dashboard%2'],
    'array' => [['/dashboard']],
    'too long' => [str_repeat('a', 513)],
]);

it('preserves an allowed internal target through actual login', function (): void {
    Notification::fake();
    $user = eligibleOwner('owner@salon.co.ke');
    $destination = '/subscription/invoices?page=2';

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', [
        'email' => $user->email,
        'redirect' => $destination,
    ])->assertStatus(202);

    expect(MagicLoginToken::query()->firstOrFail()->redirect_path)->toBe($destination);
    $notification = Notification::sent($user, MagicLoginLinkNotification::class)->sole();
    parse_str((string) parse_url($notification->toMail($user)->actionUrl, PHP_URL_QUERY), $query);

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link/verify', ['token' => $query['token']])
        ->assertOk()
        ->assertJsonPath('meta.redirect_path', $destination);
});

it('revalidates a previously stored return target at consumption', function (): void {
    $user = eligibleOwner('owner@salon.co.ke');
    $raw = issueBoundMagicLink($user, 'merchant_administrator', '/billing/settings');

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link/verify', ['token' => $raw])
        ->assertOk()
        ->assertJsonPath('meta.redirect_path', '/dashboard');
});

it('returns the same 202 and sends nothing when the email does not exist', function (): void {
    Notification::fake();

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => 'ghost@nowhere.co.ke'])
        ->assertStatus(202)
        ->assertJsonPath('message', 'If the email exists and is active, a link was sent.');

    expect(MagicLoginToken::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('sends nothing for a suspended user but still returns 202', function (): void {
    Notification::fake();
    User::factory()->suspended()->create(['email' => 'suspended@salon.co.ke']);

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => 'suspended@salon.co.ke'])
        ->assertStatus(202);

    expect(MagicLoginToken::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('normalizes the email before lookup and storage', function (): void {
    Notification::fake();
    $user = eligibleOwner('owner@salon.co.ke');

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => '  Owner@Salon.CO.KE '])
        ->assertStatus(202);

    expect(MagicLoginToken::query()->where('email', 'owner@salon.co.ke')->count())->toBe(1);
    Notification::assertSentTo($user, MagicLoginLinkNotification::class);
});

it('rejects an invalid email with a structured validation envelope', function (): void {
    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => 'not-an-email'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['code', 'message', 'fields' => ['email'], 'meta']]);
});

it('throttles repeated requests for the same email with a structured 429', function (): void {
    Notification::fake();
    User::factory()->create(['email' => 'busy@salon.co.ke']);

    // Limiter: 3/min per email.
    for ($i = 0; $i < 3; $i++) {
        postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => 'busy@salon.co.ke'])
            ->assertStatus(202);
    }

    postOnHost('merchant_administrator', '/api/v1/auth/magic-link', ['email' => 'busy@salon.co.ke'])
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'rate_limited');
});

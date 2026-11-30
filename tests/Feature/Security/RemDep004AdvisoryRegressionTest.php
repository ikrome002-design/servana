<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Symfony\Component\Mime\Header\ParameterizedHeader;

uses(RefreshDatabase::class)->group('security', 'rem-dep-004');

/*
 |==============================================================================
 | REM-DEP-004 — inherited Composer advisories (docs/proof/rem-dep-004.md).
 |
 | Sixteen advisories against eight locked packages were published after PR #70's CI
 | (laravel/framework, symfony/filesystem, http-foundation, http-kernel, mailer, mime,
 | routing and yaml). The remediation is a lock-only patch update; no application code
 | changes. These tests pin the Servana-observable behaviour at the advisory surfaces:
 |
 |  - the installed versions never fall back below the first fixed releases;
 |  - absolute URLs keep the request host when an UNTRUSTED client forges forwarded
 |    headers, and follow them only from a configured proxy (CVE-2026-135802, -123339,
 |    -133743 class: client-chosen host in generated URLs);
 |  - HEAD requests meet the same authentication boundary as GET (CVE-2026-118514 class);
 |  - MIME parameter names with non-token characters are refused rather than written into
 |    a mail header (CVE-2026-45070).
 |
 | Synthetic fixtures only: no network, no provider, no credential.
 */

afterEach(function (): void {
    TrustProxies::flushState();
    Request::setTrustedProxies([], -1);
});

it('keeps every advisory-affected package at or above its first fixed release', function (string $package, string $firstFixed): void {
    $installed = ltrim((string) InstalledVersions::getPrettyVersion($package), 'v');

    expect(version_compare($installed, $firstFixed, '>='))
        ->toBeTrue("{$package} {$installed} is below the first fixed release {$firstFixed}.");
})->with([
    'laravel/framework' => ['laravel/framework', '12.71.0'],
    'symfony/filesystem' => ['symfony/filesystem', '7.4.23'],
    'symfony/http-foundation' => ['symfony/http-foundation', '7.4.23'],
    'symfony/http-kernel' => ['symfony/http-kernel', '7.4.24'],
    'symfony/mailer' => ['symfony/mailer', '7.4.24'],
    'symfony/mime' => ['symfony/mime', '7.4.22'],
    'symfony/routing' => ['symfony/routing', '7.4.24'],
    'symfony/yaml' => ['symfony/yaml', '7.4.23'],
]);

it('stays on the pinned Laravel 12 line', function (): void {
    // ADR-001 / CLAUDE.md §1: the remediation is a patch update, never a framework major.
    expect(InstalledVersions::getPrettyVersion('laravel/framework'))->toStartWith('v12.');
});

/**
 * A probe route that reports what the framework believes the request origin is and the
 * absolute URLs it generates from it. Registered per test, outside every route file.
 */
function remDep004RegisterUrlProbe(): void
{
    Route::get('/__rem-dep-004/url-probe', fn () => response()->json([
        'host' => request()->getHost(),
        'scheme' => request()->getScheme(),
        'url' => url('/probe'),
        'asset' => asset('probe.css'),
    ]));
}

/** The request origin the suite uses for an account host, e.g. `http://finance.servana.test:8080`. */
function remDep004Origin(string $accountKey): string
{
    return rtrim(accountHostUrl($accountKey, '/'), '/');
}

it('keeps generated absolute URLs on the request host when an untrusted client forges forwarded headers', function (): void {
    remDep004RegisterUrlProbe();
    $host = accountHostName('merchant_finance');
    $origin = remDep004Origin('merchant_finance');

    $response = test()
        ->withHeaders([
            'X-Forwarded-Host' => 'attacker.example',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '8443',
            'X-Forwarded-For' => '203.0.113.50',
            'Forwarded' => 'for=203.0.113.50;host=attacker.example;proto=https',
        ])
        ->getJson(accountHostUrl('merchant_finance', '/__rem-dep-004/url-probe'))
        ->assertOk();

    expect($response->json('host'))->toBe($host)
        ->and($response->json('scheme'))->toBe('http')
        ->and($response->json('url'))->toBe("{$origin}/probe")
        ->and($response->json('asset'))->toBe("{$origin}/probe.css")
        ->and((string) $response->getContent())->not->toContain('attacker.example')
        ->and((string) $response->getContent())->not->toContain('8443');
});

it('ignores forwarded headers from a client that is not the configured proxy', function (): void {
    remDep004RegisterUrlProbe();
    TrustProxies::at(['10.20.30.40']);

    $response = test()
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withHeaders(['X-Forwarded-Host' => 'attacker.example', 'X-Forwarded-Proto' => 'https'])
        ->getJson(accountHostUrl('merchant_finance', '/__rem-dep-004/url-probe'))
        ->assertOk();

    expect($response->json('url'))->toBe(remDep004Origin('merchant_finance').'/probe');
});

it('still honours forwarded headers from the configured proxy (positive control)', function (): void {
    // Without this control the two denials above would also pass if forwarded headers were
    // simply broken, which would silently regress the real edge deployment (UI-02 §4.7).
    remDep004RegisterUrlProbe();
    TrustProxies::at(['10.20.30.40']);
    $forwardedHost = accountHostName('merchant_personnel');

    $response = test()
        ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
        ->withHeaders(['X-Forwarded-Host' => $forwardedHost, 'X-Forwarded-Proto' => 'https'])
        ->getJson(accountHostUrl('merchant_finance', '/__rem-dep-004/url-probe'))
        ->assertOk();

    expect($response->json('host'))->toBe($forwardedHost)
        ->and($response->json('url'))->toBe("https://{$forwardedHost}/probe");
});

it('applies the authentication boundary to HEAD exactly as to GET', function (): void {
    $url = accountHostUrl('merchant_administrator', '/api/v1/me');

    $get = test()->getJson($url);
    $head = test()->call('HEAD', $url, server: ['HTTP_ACCEPT' => 'application/json']);

    expect($get->getStatusCode())->toBe(401)
        ->and($head->getStatusCode())->toBe(401);
});

it('serves HEAD to an authenticated principal like GET (positive control)', function (): void {
    [$admin] = activeAdmin();

    test()->actingAs($admin, 'sanctum')->getJson('/api/v1/me')->assertOk();
    $head = test()->actingAs($admin, 'sanctum')
        ->call('HEAD', '/api/v1/me', server: ['HTTP_ACCEPT' => 'application/json']);

    expect($head->getStatusCode())->toBe(200);
});

it('refuses a MIME parameter name containing non-token characters', function (string $parameterName): void {
    $header = new ParameterizedHeader('Content-Disposition', 'attachment');

    expect(fn () => $header->setParameter($parameterName, 'statement.pdf'))
        ->toThrow(RfcComplianceException::class);
})->with([
    'CRLF header injection' => ["filename\r\nBcc: attacker@example.test"],
    'embedded space' => ['file name'],
    'semicolon parameter splice' => ['filename;size'],
    'quote' => ['file"name'],
    'equals sign' => ['filename=x'],
]);

it('still writes a token parameter name and quotes an unsafe value (positive control)', function (): void {
    $header = new ParameterizedHeader('Content-Disposition', 'attachment', ['filename' => 'Invoice INV-0001.pdf']);

    expect($header->getBodyAsString())->toBe('attachment; filename="Invoice INV-0001.pdf"');
});

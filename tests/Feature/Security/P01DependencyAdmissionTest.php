<?php

declare(strict_types=1);

use Composer\InstalledVersions;

uses()->group('security', 'p01');

it('retains the compatible fixed package floors required by the December P01 audit', function (string $package, string $fixed): void {
    $installed = ltrim((string) InstalledVersions::getPrettyVersion($package), 'v');

    expect(version_compare($installed, $fixed, '>='))->toBeTrue("{$package} is below {$fixed}.");
    expect(explode('.', $installed)[0])->toBe(explode('.', $fixed)[0]);
})->with([
    'guzzle' => ['guzzlehttp/guzzle', '7.19.1'],
    'psr7' => ['guzzlehttp/psr7', '2.13.8'],
    'framework' => ['laravel/framework', '12.77.0'],
    'pint' => ['laravel/pint', '1.30.7'],
    'commonmark' => ['league/commonmark', '2.10.9'],
    'carbon' => ['nesbot/carbon', '3.15.2'],
    'error-handler' => ['symfony/error-handler', '7.4.27'],
    'http-foundation' => ['symfony/http-foundation', '7.4.27'],
    'http-kernel' => ['symfony/http-kernel', '7.4.27'],
    'mailer' => ['symfony/mailer', '7.4.27'],
    'mime' => ['symfony/mime', '7.4.27'],
    'psr-http-message-bridge' => ['symfony/psr-http-message-bridge', '7.4.27'],
    'routing' => ['symfony/routing', '7.4.27'],
    'dotenv' => ['vlucas/phpdotenv', '5.8.1'],
]);

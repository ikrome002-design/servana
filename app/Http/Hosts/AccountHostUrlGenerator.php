<?php

declare(strict_types=1);

namespace App\Http\Hosts;

use Illuminate\Contracts\Config\Repository as Config;
use InvalidArgumentException;

/**
 * Builds absolute URLs for an account host from the allowlist (Phase UI-02; ADR-016).
 *
 * The target host is ALWAYS taken from the registry, never from the incoming request's
 * `Host` header. That is what stops a poisoned host from being reflected into a link — the
 * classic password-reset-poisoning shape, which matters here because UI-03 will build Magic
 * Link URLs on top of this service.
 *
 * UI-02 provides the foundation only. Magic Link host binding itself is UI-03 (ADR-019).
 */
final class AccountHostUrlGenerator
{
    /** Public destinations and authenticated pages shared by every account experience. */
    private const SHARED_RETURN_PATHS = [
        '/', '/faq', '/legal/data-policy', '/legal/privacy-policy', '/legal/terms-of-service',
        '/dashboard', '/get-started',
    ];

    /**
     * Implemented navigation destinations in each account's router. A placeholder represents
     * one ULID segment; opening a record still requires the ordinary server-side authorization.
     */
    private const ACCOUNT_RETURN_PATHS = [
        'super_administrator' => [
            '/platform', '/billing/settings', '/billing/plans', '/billing/prices', '/billing/promotions',
            '/billing/free-periods', '/billing/preferred-personnel-fees', '/billing/sms',
            '/merchants/registrations', '/merchants', '/merchants/{ulid}', '/billing/subscriptions',
            '/audit', '/platform-access', '/platform/feature-flags', '/account',
        ],
        'merchant_administrator' => [
            '/merchant', '/setup', '/merchant/profile', '/branches', '/branches/{ulid}', '/staff', '/search',
            '/subscription', '/subscription/plan', '/subscription/invoices', '/subscription/invoices/{ulid}',
            '/compensation', '/compensation/payout-approvals', '/finance/period-reopen-approvals', '/account',
        ],
        'merchant_branch' => [
            '/branch', '/branch/profile', '/branch/calendar', '/branch/day', '/services', '/staff', '/search',
            '/operations/queue', '/operations/appointments', '/finance/invoices', '/finance/payments',
            '/finance/receipts', '/cash-up', '/audit', '/account',
        ],
        'merchant_human_resource' => [
            '/hr', '/staff', '/staff/{ulid}', '/staff/{ulid}/lifecycle', '/eligibility', '/availability', '/search',
            '/compensation', '/compensation/{ulid}', '/compensation/{ulid}/setup',
            '/compensation/{ulid}/history', '/payouts', '/audit', '/account',
        ],
        'merchant_finance' => [
            '/finance', '/tasks', '/payments/validations', '/payments/validations/{ulid}', '/payments/duplicates', '/search',
            '/invoices', '/finance/invoices', '/finance/invoices/{ulid}', '/payments',
            '/payments/partial-split', '/receipts', '/finance/receipts/{ulid}', '/disputes',
            '/refunds', '/finance/refunds/{ulid}', '/finance/disputes/{ulid}', '/cash-up', '/finance/cash-up/{ulid}',
            '/periods', '/payouts', '/compensation/liabilities',
            '/compensation/queries', '/exports', '/audit', '/settings',
        ],
        'merchant_front_office' => [
            '/front-office', '/search', '/clients', '/clients/{ulid}', '/appointments', '/appointments/{ulid}',
            '/walk-ins', '/queue', '/queue/{ulid}', '/sessions', '/invoices', '/invoices/{ulid}',
            '/receipts/{ulid}', '/payments/status', '/activity', '/account',
        ],
        'merchant_personnel' => [
            '/personnel', '/search', '/work/queue', '/work/appointments', '/work/sessions', '/work/history',
            '/work/preferred-requests', '/clients', '/messages/compose', '/messages', '/earnings',
            '/earnings/commission', '/earnings/salary', '/earnings/payouts', '/earnings/terms',
            '/earnings/statements', '/earnings/queries', '/availability', '/account',
        ],
        'merchant_audit' => [
            '/audit', '/search', '/audit/{ulid}', '/audit/flags', '/audit/flags/{ulid}', '/audit/operations', '/audit/finance',
            '/audit/compensation', '/audit/access', '/audit/privacy-preferred', '/exports',
            '/exports/history', '/exports/{ulid}', '/audit/integrity', '/account',
        ],
    ];

    public function __construct(
        private readonly AccountHostRegistry $registry,
        private readonly Config $config,
    ) {}

    /**
     * Absolute URL for a path on an account host.
     *
     * @param  string  $accountKey  one of the eight canonical account keys
     * @param  string  $path  a SAFE relative path beginning with `/`
     *
     * @throws InvalidArgumentException on an unknown account or an unsafe path
     */
    public function to(string $accountKey, string $path = '/', ?string $environment = null): string
    {
        if (! in_array($accountKey, $this->registry->accountKeys(), true)) {
            throw new InvalidArgumentException("Unknown account key: {$accountKey}");
        }

        $environment ??= $this->registry->environment();
        $host = $this->registry->hostForAccount($accountKey, $environment);

        return $this->scheme($environment).'://'.$host.$this->port($environment).$this->safePath($path);
    }

    /** Absolute URL of an account's authenticated home (`/dashboard` for every account). */
    public function dashboard(string $accountKey, ?string $environment = null): string
    {
        /** @var string $route */
        $route = $this->config->get(
            "account_hosts.accounts.{$accountKey}.default_authenticated_route",
            '/dashboard',
        );

        return $this->to($accountKey, $route, $environment);
    }

    /**
     * Validate the URL syntax of a server-generated relative account path.
     *
     * Returns the normalized relative path, or null when it is unsafe. A protocol-relative
     * (`//evil.test`), absolute (`https://evil.test`), backslash-smuggled or non-rooted value
     * is rejected rather than "cleaned". User-provided return destinations go through the
     * account-specific allowlist in safeReturnPath().
     */
    public function safeRelativePath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $candidate = trim($path);

        if ($candidate === '' || ! str_starts_with($candidate, '/')) {
            return null;
        }
        // `//host` is protocol-relative and `/\host` is treated as such by some parsers.
        if (str_starts_with($candidate, '//') || str_starts_with($candidate, '/\\')) {
            return null;
        }
        if (str_contains($candidate, '\\') || preg_match('/[\x00-\x1F\x7F]/', $candidate) === 1) {
            return null;
        }
        // A scheme anywhere in a value that claims to be a path is an absolute URL smuggled
        // past the leading-slash check.
        if (preg_match('#^/+[a-z][a-z0-9+.-]*://#i', $candidate) === 1) {
            return null;
        }

        return $candidate;
    }

    /**
     * A user-supplied post-auth navigation target (P01 / SRV-BE-01). The destination must
     * belong to the resolved target account, at both issuance and consumption. Accept only
     * the canonical spelling and the bounded, harmless pagination query; never decode a
     * candidate into a different path or carry an authentication/redirect endpoint forward.
     */
    public function safeReturnPath(mixed $path, string $accountKey): ?string
    {
        if (! is_string($path) || strlen($path) > 512 || ! isset(self::ACCOUNT_RETURN_PATHS[$accountKey])) {
            return null;
        }

        $parts = explode('?', $path, 2);
        $route = $parts[0];
        $query = $parts[1] ?? null;

        if (preg_match('~\A/(?:[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*)?\z~', $route) !== 1) {
            return null;
        }

        if ($query !== null && preg_match('/\Apage=[1-9][0-9]{0,8}\z/', $query) !== 1) {
            return null;
        }

        $routePattern = preg_replace('~(?<=/)[0-7][0-9A-HJKMNP-TV-Z]{25}(?=/|$)~i', '{ulid}', $route);
        $allowed = array_merge(self::SHARED_RETURN_PATHS, self::ACCOUNT_RETURN_PATHS[$accountKey]);

        return in_array($routePattern, $allowed, true) ? $path : null;
    }

    private function safePath(string $path): string
    {
        $safe = $this->safeRelativePath($path);

        if ($safe === null) {
            throw new InvalidArgumentException('Unsafe account URL path rejected.');
        }

        return $safe;
    }

    private function scheme(string $environment): string
    {
        return match ($environment) {
            'production' => (string) $this->config->get('account_hosts.url.production_scheme', 'https'),
            'staging' => (string) $this->config->get('account_hosts.url.staging_scheme', 'https'),
            default => (string) $this->config->get('account_hosts.url.local_scheme', 'http'),
        };
    }

    /** Local development is published on a container port; production and staging are not. */
    private function port(string $environment): string
    {
        if ($environment === 'production' || $environment === 'staging') {
            return '';
        }

        $port = $this->config->get('account_hosts.url.local_port');

        return ($port === null || $port === '' || (int) $port === 0) ? '' : ':'.(int) $port;
    }
}

<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

uses()->group('docs', 'p00', 'contracts');

/*
 |==============================================================================
 | P00 — November 2026 change-set adoption contract (ADR-026).
 |
 | P00 adopts two owner-supplied plans as the authority for the November change set while every
 | proposal in them stays unapproved until its owning phase. This guard keeps that adoption honest,
 | offline and deterministically:
 |
 |   1. the adoption ADR exists and is not a stub;
 |   2. the adopted plans exist at the root with exactly the bytes ADR-026 pins — an edit to either
 |      plan is a reviewed change that updates the ADR in the same PR, never a silent drift;
 |   3. no PROPOSED November permission key (Backend plan D.2/D.6) and no `guide.use` key has entered
 |      the canonical matrix — a key lands only in its owning phase after written approval (DEC-04);
 |   4. both workflow guides name the adopted plans and ADR-026, keep the v4 plan as an authority, and
 |      no longer name the relocated project root as current.
 |
 | It asserts what the adoption RECORDS. It never asserts that any November behaviour exists.
 */

const P00_ADR = 'docs/architecture/adr/0026-november-2026-change-set-adoption.md';

/** @var array<string, string> plan file => SHA-256 pinned by ADR-026 */
const P00_ADOPTED_PLANS = [
    'Servana_Backend_Software_Development_Plan.md' => 'de548d29f0d2775c3c9abb0c25aceea8e8e19be95f93b853070560e0ae027882',
    'Servana_Frontend_Software_Development_Plan.md' => '5f77391728a7ff121a0843a0e2aeaf86232dee7f5c422e776376cf6df6ae9bdd',
];

/** Backend plan D.2 and D.6 — PROPOSED, not approved; plus the explicit non-key `guide.use`. */
const P00_PROPOSED_KEYS = [
    'staff.authenticator.reset', 'merchant.regional.manage', 'branch.payments.configure',
    'payments.online.initiate', 'payments.online.refund', 'merchant.settlement.view',
    'platform.service_charge.configure', 'platform.payment_pricing.configure',
    'platform.payment_gateway_preferences.view', 'platform.payment_gateway_preferences.manage',
    'platform.payout_programmes.manage', 'merchant.payout_preferences.manage', 'merchant.payables.view',
    'guide.use',
];

it('records the adoption decision in a complete ADR', function (): void {
    $path = base_path(P00_ADR);
    expect(file_exists($path))->toBeTrue('ADR-026 (November change-set adoption) is missing.');

    $text = (string) file_get_contents($path);
    $missing = [];
    foreach ([
        '- **Status:**', '- **Date:**', '## Context', '## Problem proven', '## Decision', '## Scope',
        '## Non-goals', '## Security implications', '## Consequences', '## Rejected alternatives',
        '## Future implementation owner phase', '## Required tests', '## Traceability links',
        '## Superseded or related ADRs',
    ] as $section) {
        if (! str_contains($text, $section)) {
            $missing[] = $section;
        }
    }
    expect($missing)->toBe([], 'ADR-026 is missing sections: '.implode(', ', $missing));

    // Proposals stay proposals: the ADR must say so rather than imply approval.
    foreach (['authorises no code', 'NOT_ACTIVATABLE', 'FLOW A', 'FLOW B', 'FLOW C', 'Gate W'] as $marker) {
        expect(str_contains($text, $marker))->toBeTrue("ADR-026 does not record '{$marker}'.");
    }

    expect($text)->toContain('Q1', 'Q4', 'P04/P10c', 'a883ba41', '51a4c62d4aa8ccaa2f325a92d1dcb3f36f6465dabbd199d430c5553a4b90ee50');
});

it('pins the adopted plans to the exact bytes recorded in ADR-026', function (): void {
    $adr = (string) file_get_contents(base_path(P00_ADR));

    foreach (P00_ADOPTED_PLANS as $file => $digest) {
        $path = base_path($file);
        expect(file_exists($path))->toBeTrue("Adopted plan {$file} is missing from the repository root.");
        expect(hash_file('sha256', $path))->toBe(
            $digest,
            "{$file} changed without a reviewed ADR-026 update (digest drift).",
        );
        expect(str_contains($adr, $digest))->toBeTrue("ADR-026 does not record the digest of {$file}.");
    }

    // One authority per plan: no second copy anywhere under docs/.
    $copies = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('docs'), FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (in_array($file->getFilename(), array_keys(P00_ADOPTED_PLANS), true)) {
            $copies[] = $file->getPathname();
        }
    }
    expect($copies)->toBe([], 'A second copy of an adopted plan exists: '.implode(', ', $copies));
});

it('keeps every proposed November permission key out of the canonical matrix', function (): void {
    /** @var array{keys: array<string, mixed>} $matrix */
    $matrix = Yaml::parseFile(base_path('docs/auth/permission-matrix.yaml'));

    $present = array_values(array_filter(
        P00_PROPOSED_KEYS,
        static fn (string $key): bool => array_key_exists($key, $matrix['keys']),
    ));

    expect($present)->toBe(
        [],
        'Proposed key(s) entered the matrix without the owning-phase approval recorded in the P00 decision record: '
            .implode(', ', $present),
    );
});

it('points both workflow guides at the adopted plans and the relocated root', function (): void {
    foreach (['CLAUDE.md', 'AGENTS.md'] as $guide) {
        $text = (string) file_get_contents(base_path($guide));

        expect(str_contains($text, 'ADR-026'))->toBeTrue("{$guide} does not name ADR-026.");
        expect(str_contains($text, 'Servana Software Development Plan.md'))
            ->toBeTrue("{$guide} no longer names the v4 plan, which still governs retained behaviour.");
        expect($text)->toContain('canonical checkout reported by `git rev-parse --show-toplevel`');
    }

    $claude = (string) file_get_contents(base_path('CLAUDE.md'));
    foreach (array_keys(P00_ADOPTED_PLANS) as $file) {
        expect(str_contains($claude, $file))->toBeTrue("CLAUDE.md does not name the adopted plan {$file}.");
    }
});

it('cross-references every November work package and explicitly adopts row 00.3', function (): void {
    $contents = file(base_path('docs/proof/p00-adoption/requirement-dependency-matrix.csv'), FILE_IGNORE_NEW_LINES);
    expect($contents)->not->toBeFalse();

    array_shift($contents);
    $rows = [];
    $categories = [];
    foreach ($contents as $line) {
        [$category, $id, , , , , , , $decisions, $tests, $phase] = str_getcsv($line, escape: '');
        expect($rows)->not->toHaveKey($id);
        $rows[$id] = [$decisions, $tests, $phase];
        $categories[$category][] = $id;
    }

    expect($categories['change_row'])->toHaveCount(80)
        ->and($categories['work_package'])->toHaveCount(26)
        ->and($categories['frontend_work_package'])->toHaveCount(22)
        ->and($rows['00.3'])->toBe(['DEC-07, DEC-10', 'T-BE-061, T-BE-180', 'P04, P10c'])
        ->and($rows['OD.8'][1])->toBe('T-BE-315')
        ->and($rows['SRV-BE-01'][1])->toBe('T-BE-010, T-BE-011, T-BE-012')
        ->and($rows['SRV-FE-21'][2])->toBe('P10h')
        ->and($rows['SRV-FE-22'][2])->toStartWith('P10i');
});

it('records each owner decision without treating planning as activation', function (): void {
    $decisions = (string) file_get_contents(base_path('docs/proof/p00-adoption/source-authority-and-decisions.md'));
    $index = (string) file_get_contents(base_path('docs/architecture/adr/README.md'));
    preg_match_all('/^\| (DEC-\d\d) \|/m', $decisions, $ids);
    expect($ids[1])->toBe(array_map(static fn (int $number): string => sprintf('DEC-%02d', $number), range(1, 34)))
        ->and($decisions)->toContain('Each remaining activation gate', 'Actual Approval integration evidence')
        ->and($index)->toContain('0026-november-2026-change-set-adoption.md');
});

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEC-P00-01 B1/B2 (owner amendment 1 December 2026, §§5.1–5.2) — successor lineage and exact-version
 * review for `platform_fee_configurations`. Forward-only EXPAND of the shipped Phase 20E table (the
 * 2026_07_13_000001 migration is NOT edited). Additive and nullable; no existing row is rewritten.
 *
 *   - `version` — the reviewed-content version. A checker approves exactly one version; every material
 *     draft edit increments it, so a change-then-revert or two edits inside one clock tick still differ.
 *     Rows that exist when this migration runs keep NULL ("legacy": authorship of their terms cannot be
 *     established — the retained update event names no fields). The column default (1) is set only
 *     AFTER the column exists, so PostgreSQL does not backfill legacy rows. A NULL-version row is never
 *     approved, edited or auto-activated (fail closed).
 *   - `predecessor_id` — explicit lineage: the active configuration a successor PROPOSAL replaces.
 *   - `predecessor_prior_effective_to` — the predecessor's `effective_to` immediately before this
 *     successor's approval bounded it at the successor's `effective_from`; restored if the approved
 *     successor is cancelled before it takes effect. Meaningful only when `predecessor_id` is set and the
 *     row was approved.
 *
 * Integrity, enforced in the database for NEW (versioned) rows only, so no historical row is rejected:
 *   - maker ≠ checker: a versioned row can never persist `approved_by = created_by`
 *     (same pattern as platform_feature_flag_change_requests, UI-08);
 *   - lineage only on versioned rows; a row is never its own predecessor;
 *   - at most one approved (scheduled/active/superseded) successor per predecessor — two competing
 *     proposals for the same predecessor cannot both be approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE platform_fee_configurations ADD COLUMN version integer NULL');
        DB::statement('ALTER TABLE platform_fee_configurations ALTER COLUMN version SET DEFAULT 1');
        DB::statement(
            'ALTER TABLE platform_fee_configurations ADD COLUMN predecessor_id bigint NULL
             REFERENCES platform_fee_configurations(id) ON DELETE RESTRICT'
        );
        DB::statement('ALTER TABLE platform_fee_configurations ADD COLUMN predecessor_prior_effective_to date NULL');

        DB::statement(
            'ALTER TABLE platform_fee_configurations ADD CONSTRAINT platform_fee_configurations_version_positive_check
             CHECK (version IS NULL OR version >= 1)'
        );
        DB::statement(
            'ALTER TABLE platform_fee_configurations ADD CONSTRAINT platform_fee_configurations_versioned_maker_checker_check
             CHECK (version IS NULL OR approved_by IS NULL OR approved_by <> created_by)'
        );
        DB::statement(
            'ALTER TABLE platform_fee_configurations ADD CONSTRAINT platform_fee_configurations_lineage_versioned_check
             CHECK (predecessor_id IS NULL OR version IS NOT NULL)'
        );
        DB::statement(
            'ALTER TABLE platform_fee_configurations ADD CONSTRAINT platform_fee_configurations_not_own_predecessor_check
             CHECK (predecessor_id IS NULL OR predecessor_id <> id)'
        );

        DB::statement(
            'CREATE INDEX platform_fee_configurations_predecessor_index ON platform_fee_configurations (predecessor_id)'
        );
        DB::statement(
            "CREATE UNIQUE INDEX platform_fee_configurations_single_approved_successor
             ON platform_fee_configurations (predecessor_id)
             WHERE predecessor_id IS NOT NULL AND status IN ('scheduled','active','superseded')"
        );
    }

    /**
     * Isolated-environment rollback only. In a shared or production database this would discard
     * lineage and reviewed-version evidence; repair forward instead (ADR-004).
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS platform_fee_configurations_single_approved_successor');
        DB::statement('DROP INDEX IF EXISTS platform_fee_configurations_predecessor_index');
        DB::statement('ALTER TABLE platform_fee_configurations DROP CONSTRAINT IF EXISTS platform_fee_configurations_not_own_predecessor_check');
        DB::statement('ALTER TABLE platform_fee_configurations DROP CONSTRAINT IF EXISTS platform_fee_configurations_lineage_versioned_check');
        DB::statement('ALTER TABLE platform_fee_configurations DROP CONSTRAINT IF EXISTS platform_fee_configurations_versioned_maker_checker_check');
        DB::statement('ALTER TABLE platform_fee_configurations DROP CONSTRAINT IF EXISTS platform_fee_configurations_version_positive_check');
        DB::statement('ALTER TABLE platform_fee_configurations DROP COLUMN IF EXISTS predecessor_prior_effective_to');
        DB::statement('ALTER TABLE platform_fee_configurations DROP COLUMN IF EXISTS predecessor_id');
        DB::statement('ALTER TABLE platform_fee_configurations DROP COLUMN IF EXISTS version');
    }
};

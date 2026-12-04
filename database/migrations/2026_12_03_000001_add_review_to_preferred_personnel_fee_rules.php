<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preferred_personnel_fee_rules', function (Blueprint $table): void {
            $table->integer('version')->nullable();
            $table->foreignId('predecessor_id')->nullable()->constrained('preferred_personnel_fee_rules')->restrictOnDelete();
            $table->integer('predecessor_revision')->nullable();
            $table->integer('window_revision')->nullable();
            $table->date('predecessor_original_end')->nullable();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE preferred_personnel_fee_rules ADD CONSTRAINT preferred_fee_rule_review_check CHECK (
                (predecessor_id IS NULL AND predecessor_revision IS NULL AND predecessor_original_end IS NULL)
                OR (version IS NOT NULL AND predecessor_id <> id AND predecessor_id IS NOT NULL
                    AND predecessor_revision IS NOT NULL AND predecessor_revision >= 0)
            ), ADD CONSTRAINT preferred_fee_rule_approval_check CHECK (
                (window_revision IS NULL OR window_revision >= 1)
                AND (version IS NULL OR (
                    version >= 1 AND created_by IS NOT NULL
                    AND (approved_by IS NULL) = (approved_at IS NULL)
                    AND (approved_by IS NULL OR approved_by <> created_by)
                    AND (status <> 'draft' OR approved_by IS NULL)
                    AND (status IN ('draft', 'cancelled') OR approved_by IS NOT NULL)
                ))
            )
            SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX preferred_fee_rule_one_approved_successor
            ON preferred_personnel_fee_rules (predecessor_id)
            WHERE predecessor_id IS NOT NULL AND version IS NOT NULL AND approved_at IS NOT NULL AND status <> 'cancelled'
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX preferred_fee_rule_one_approved_successor');
        DB::statement('ALTER TABLE preferred_personnel_fee_rules DROP CONSTRAINT preferred_fee_rule_review_check, DROP CONSTRAINT preferred_fee_rule_approval_check');

        Schema::table('preferred_personnel_fee_rules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('predecessor_id');
            $table->dropColumn(['version', 'predecessor_revision', 'window_revision', 'predecessor_original_end']);
        });
    }
};

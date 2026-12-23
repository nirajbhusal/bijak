<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A bill can be cancelled once, with a reason; the cancellation itself can never be undone or reworded. */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->timestampTz('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason')->nullable();
        });

        $this->replaceGuard("'print_count','printed_at','printed_by','sync_status','synced_realtime','synced_at','sync_attempts','sync_error','cancelled_at','cancelled_by','cancel_reason'", true);
    }

    public function down(): void
    {
        $this->replaceGuard("'print_count','printed_at','printed_by','sync_status','synced_realtime','synced_at','sync_attempts','sync_error'", false);

        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
        });
    }

    private function replaceGuard(string $mutableColumns, bool $withCancellation): void
    {
        $cancellationRule = $withCancellation ? <<<'SQL'
                IF OLD.cancelled_at IS NOT NULL AND (NEW.cancelled_at, NEW.cancelled_by, NEW.cancel_reason) IS DISTINCT FROM (OLD.cancelled_at, OLD.cancelled_by, OLD.cancel_reason) THEN
                    RAISE EXCEPTION 'bijak: a cancellation cannot be changed or undone';
                END IF;
        SQL : '';

        DB::unprepared(<<<SQL
            CREATE OR REPLACE FUNCTION bijak_document_guard() RETURNS trigger AS \$\$
            BEGIN
                IF (to_jsonb(NEW) - ARRAY[{$mutableColumns}]) IS DISTINCT FROM (to_jsonb(OLD) - ARRAY[{$mutableColumns}]) THEN
                    RAISE EXCEPTION 'bijak: an issued document cannot be edited; issue a credit or debit note instead';
                END IF;
                IF NEW.print_count < OLD.print_count THEN
                    RAISE EXCEPTION 'bijak: print_count cannot decrease';
                END IF;
                {$cancellationRule}
                RETURN NEW;
            END \$\$ LANGUAGE plpgsql;
        SQL);
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The IRD sales register reports when a bill was last printed and by whom. */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->timestampTz('printed_at')->nullable();
            $table->foreignId('printed_by')->nullable()->constrained('users');
        });

        $this->replaceGuard("'print_count','printed_at','printed_by','sync_status','synced_realtime','synced_at','sync_attempts','sync_error'");
    }

    public function down(): void
    {
        $this->replaceGuard("'print_count','sync_status','synced_realtime','synced_at','sync_attempts','sync_error'");

        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('printed_by');
            $table->dropColumn('printed_at');
        });
    }

    /** Everything on an issued document stays frozen except the listed bookkeeping columns. */
    private function replaceGuard(string $mutableColumns): void
    {
        DB::unprepared(<<<SQL
            CREATE OR REPLACE FUNCTION bijak_document_guard() RETURNS trigger AS \$\$
            BEGIN
                IF (to_jsonb(NEW) - ARRAY[{$mutableColumns}]) IS DISTINCT FROM (to_jsonb(OLD) - ARRAY[{$mutableColumns}]) THEN
                    RAISE EXCEPTION 'bijak: an issued document cannot be edited; issue a credit or debit note instead';
                END IF;
                IF NEW.print_count < OLD.print_count THEN
                    RAISE EXCEPTION 'bijak: print_count cannot decrease';
                END IF;
                RETURN NEW;
            END \$\$ LANGUAGE plpgsql;
        SQL);
    }
};

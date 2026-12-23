<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One row per seal written to the Solana blockchain. Rows are append-only. */
    public function up(): void
    {
        Schema::create('anchors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('first_document_id')->nullable();
            $t->unsignedBigInteger('last_document_id')->nullable();
            $t->unsignedInteger('document_count')->default(0);
            $t->char('merkle_root', 64)->nullable();
            $t->unsignedBigInteger('audit_log_id');
            $t->char('audit_hash', 64);
            $t->string('cluster', 20);
            $t->string('address', 64);
            $t->string('signature', 100)->unique();
            $t->timestampTz('created_at');
            $t->index(['first_document_id', 'last_document_id']);
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER anchors_immutable BEFORE UPDATE OR DELETE ON anchors FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER anchors_no_truncate BEFORE TRUNCATE ON anchors EXECUTE FUNCTION bijak_forbid_change();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('anchors');
    }
};

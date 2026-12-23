<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('pan', 9)->unique();
            $t->string('address')->nullable();
            $t->string('category')->default('retail');
            $t->boolean('vat_registered')->default(true);
            $t->timestamps();
        });

        Schema::create('parties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->string('name');
            $t->string('pan', 9)->nullable();
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->boolean('is_customer')->default(true);
            $t->boolean('is_supplier')->default(false);
            $t->timestamps();
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->string('name');
            $t->string('code')->nullable();
            $t->string('unit')->default('pcs');
            $t->decimal('price', 14, 2)->default(0);
            $t->string('tax_category')->default('taxable'); // taxable | exempt | zero_rated
            $t->timestamps();
        });

        // One row per (business, fiscal year, document type). Locked FOR UPDATE on issue => gapless numbers.
        Schema::create('document_sequences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->string('fiscal_year', 9); // e.g. 2083.084
            $t->string('type');
            $t->unsignedBigInteger('last_number')->default(0);
            $t->unique(['business_id', 'fiscal_year', 'type']);
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->string('type'); // invoice | credit_note | debit_note
            $t->string('fiscal_year', 9);
            $t->unsignedBigInteger('number');
            $t->foreignId('reference_document_id')->nullable()->constrained('documents');
            $t->string('reason')->nullable();
            $t->foreignId('party_id')->nullable()->constrained();
            $t->string('buyer_name')->nullable();
            $t->string('buyer_pan', 9)->nullable();
            $t->date('issued_on');
            $t->string('issued_on_bs', 10);
            $t->decimal('taxable_amount', 16, 2);
            $t->decimal('exempt_amount', 16, 2);
            $t->decimal('zero_rated_amount', 16, 2);
            $t->decimal('discount_amount', 16, 2);
            $t->decimal('vat_amount', 16, 2);
            $t->decimal('total_amount', 16, 2);
            $t->string('payment_mode')->default('cash');
            $t->foreignId('issued_by')->nullable()->constrained('users');
            $t->timestampTz('issued_at');
            // The only mutable columns (enforced by trigger below):
            $t->unsignedInteger('print_count')->default(0);
            $t->string('sync_status')->default('pending'); // pending | synced | failed
            $t->boolean('synced_realtime')->nullable();
            $t->timestampTz('synced_at')->nullable();
            $t->unsignedInteger('sync_attempts')->default(0);
            $t->text('sync_error')->nullable();
            $t->unique(['business_id', 'type', 'fiscal_year', 'number']);
            $t->index(['business_id', 'sync_status']);
        });

        Schema::create('document_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained();
            $t->foreignId('item_id')->nullable()->constrained();
            $t->string('description');
            $t->string('unit')->default('pcs');
            $t->decimal('quantity', 14, 3);
            $t->decimal('rate', 14, 2);
            $t->decimal('discount', 14, 2)->default(0);
            $t->string('tax_category');
            $t->decimal('amount', 16, 2); // quantity * rate - discount, before VAT
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->nullable()->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action');
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->jsonb('data')->nullable();
            $t->timestampTz('created_at');
            $t->char('prev_hash', 64)->nullable();
            $t->char('hash', 64);
        });

        // Compliance is enforced in the database itself, so no application bug
        // (or direct SQL session using the app role) can edit or delete an issued bill.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION bijak_forbid_change() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'bijak: % on % is not allowed (issued records are immutable)', TG_OP, TG_TABLE_NAME;
            END $$ LANGUAGE plpgsql;

            CREATE OR REPLACE FUNCTION bijak_document_guard() RETURNS trigger AS $$
            BEGIN
                IF (to_jsonb(NEW) - ARRAY['print_count','sync_status','synced_realtime','synced_at','sync_attempts','sync_error'])
                   IS DISTINCT FROM
                   (to_jsonb(OLD) - ARRAY['print_count','sync_status','synced_realtime','synced_at','sync_attempts','sync_error']) THEN
                    RAISE EXCEPTION 'bijak: an issued document cannot be edited; issue a credit or debit note instead';
                END IF;
                IF NEW.print_count < OLD.print_count THEN
                    RAISE EXCEPTION 'bijak: print_count cannot decrease';
                END IF;
                RETURN NEW;
            END $$ LANGUAGE plpgsql;

            CREATE TRIGGER documents_guard BEFORE UPDATE ON documents FOR EACH ROW EXECUTE FUNCTION bijak_document_guard();
            CREATE TRIGGER documents_no_delete BEFORE DELETE ON documents FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER documents_no_truncate BEFORE TRUNCATE ON documents EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER lines_immutable BEFORE UPDATE OR DELETE ON document_lines FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER lines_no_truncate BEFORE TRUNCATE ON document_lines EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER audit_immutable BEFORE UPDATE OR DELETE ON audit_logs FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER audit_no_truncate BEFORE TRUNCATE ON audit_logs EXECUTE FUNCTION bijak_forbid_change();
        SQL);
    }

    public function down(): void
    {
        foreach (['audit_logs', 'document_lines', 'documents', 'document_sequences', 'items', 'parties', 'businesses'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::unprepared('DROP FUNCTION IF EXISTS bijak_document_guard(); DROP FUNCTION IF EXISTS bijak_forbid_change();');
    }
};

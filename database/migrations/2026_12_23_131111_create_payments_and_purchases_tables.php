<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained();
            $table->string('fiscal_year', 9);
            $table->string('supplier_name');
            $table->string('supplier_pan', 9)->nullable();
            $table->string('bill_number');
            $table->date('bill_date');
            $table->string('bill_date_bs', 10);
            $table->decimal('taxable_amount', 14, 2)->default(0);
            $table->decimal('exempt_amount', 14, 2)->default(0);
            $table->decimal('vat_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->string('note')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users');
            $table->timestampTz('created_at');
            $table->timestampTz('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->string('void_reason')->nullable();
            $table->index(['business_id', 'bill_date_bs']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained();
            $table->string('direction'); // received | made
            $table->string('fiscal_year', 9);
            $table->unsignedBigInteger('number');
            $table->string('party_name');
            $table->string('party_pan', 9)->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents');
            $table->foreignId('purchase_id')->nullable()->constrained('purchases');
            $table->decimal('amount', 14, 2);
            $table->string('mode')->default('cash');
            $table->string('reference')->nullable();
            $table->date('paid_on');
            $table->string('paid_on_bs', 10);
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at');
            $table->timestampTz('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->string('void_reason')->nullable();
            $table->unique(['business_id', 'direction', 'fiscal_year', 'number']);
        });

        // A recorded purchase or payment is never edited or deleted. A mistake is voided, once, with a reason.
        DB::unprepared(<<<'SQL'
            CREATE UNIQUE INDEX purchases_one_per_supplier_bill ON purchases (business_id, supplier_pan, bill_number, fiscal_year)
                WHERE voided_at IS NULL AND supplier_pan IS NOT NULL;

            CREATE OR REPLACE FUNCTION bijak_void_guard() RETURNS trigger AS $$
            BEGIN
                IF OLD.voided_at IS NOT NULL THEN
                    RAISE EXCEPTION 'bijak: a voided record cannot be changed';
                END IF;
                IF (to_jsonb(NEW) - ARRAY['voided_at','voided_by','void_reason']) IS DISTINCT FROM (to_jsonb(OLD) - ARRAY['voided_at','voided_by','void_reason']) THEN
                    RAISE EXCEPTION 'bijak: a recorded % cannot be edited; void it and enter it again', TG_TABLE_NAME;
                END IF;
                RETURN NEW;
            END $$ LANGUAGE plpgsql;

            CREATE TRIGGER purchases_guard BEFORE UPDATE ON purchases FOR EACH ROW EXECUTE FUNCTION bijak_void_guard();
            CREATE TRIGGER purchases_no_delete BEFORE DELETE ON purchases FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER purchases_no_truncate BEFORE TRUNCATE ON purchases EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER payments_guard BEFORE UPDATE ON payments FOR EACH ROW EXECUTE FUNCTION bijak_void_guard();
            CREATE TRIGGER payments_no_delete BEFORE DELETE ON payments FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER payments_no_truncate BEFORE TRUNCATE ON payments EXECUTE FUNCTION bijak_forbid_change();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS payments_no_truncate ON payments; DROP TRIGGER IF EXISTS purchases_no_truncate ON purchases;');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('purchases');
        DB::unprepared('DROP FUNCTION IF EXISTS bijak_void_guard()');
    }
};

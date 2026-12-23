<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tds_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained();
            $table->string('fiscal_year', 9);
            $table->unsignedBigInteger('number');
            $table->string('payee_name');
            $table->string('payee_pan', 9);
            $table->string('payee_address')->nullable();
            $table->string('payment_type');
            $table->decimal('payment_amount', 14, 2);
            $table->decimal('rate', 5, 2);
            $table->decimal('tds_amount', 14, 2);
            $table->date('paid_on');
            $table->string('paid_on_bs', 10);
            $table->string('deposit_reference')->nullable();
            $table->string('deposited_on_bs', 10)->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at');
            $table->timestampTz('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->string('void_reason')->nullable();
            $table->unique(['business_id', 'fiscal_year', 'number']);
        });

        Schema::create('challans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained();
            $table->string('fiscal_year', 9);
            $table->unsignedBigInteger('number');
            $table->string('party_name');
            $table->string('party_pan', 9)->nullable();
            $table->string('destination');
            $table->string('vehicle_number')->nullable();
            $table->string('carrier')->nullable();
            $table->date('dispatched_on');
            $table->string('dispatched_on_bs', 10);
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at');
            $table->timestampTz('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->string('void_reason')->nullable();
            $table->unique(['business_id', 'fiscal_year', 'number']);
        });

        Schema::create('challan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challan_id')->constrained();
            $table->unsignedSmallInteger('position');
            $table->string('description');
            $table->decimal('quantity', 14, 3);
            $table->string('unit')->nullable();
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tds_guard BEFORE UPDATE ON tds_certificates FOR EACH ROW EXECUTE FUNCTION bijak_void_guard();
            CREATE TRIGGER tds_no_delete BEFORE DELETE ON tds_certificates FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER tds_no_truncate BEFORE TRUNCATE ON tds_certificates EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER challans_guard BEFORE UPDATE ON challans FOR EACH ROW EXECUTE FUNCTION bijak_void_guard();
            CREATE TRIGGER challans_no_delete BEFORE DELETE ON challans FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER challans_no_truncate BEFORE TRUNCATE ON challans EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER challan_lines_immutable BEFORE UPDATE OR DELETE ON challan_lines FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER challan_lines_no_truncate BEFORE TRUNCATE ON challan_lines EXECUTE FUNCTION bijak_forbid_change();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS challan_lines_no_truncate ON challan_lines; DROP TRIGGER IF EXISTS challans_no_truncate ON challans; DROP TRIGGER IF EXISTS tds_no_truncate ON tds_certificates;');
        Schema::dropIfExists('challan_lines');
        Schema::dropIfExists('challans');
        Schema::dropIfExists('tds_certificates');
    }
};

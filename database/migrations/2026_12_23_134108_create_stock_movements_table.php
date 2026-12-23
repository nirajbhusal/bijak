<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('active')->default(true);
        });

        // Stock on hand is always the sum of these rows; a wrong entry is corrected with another row, never edited.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained();
            $table->foreignId('item_id')->constrained();
            $table->decimal('quantity', 14, 3);
            $table->string('kind'); // received | adjustment | sale | return
            $table->foreignId('document_id')->nullable()->constrained('documents');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at');
            $table->index(['item_id']);
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER stock_immutable BEFORE UPDATE OR DELETE ON stock_movements FOR EACH ROW EXECUTE FUNCTION bijak_forbid_change();
            CREATE TRIGGER stock_no_truncate BEFORE TRUNCATE ON stock_movements EXECUTE FUNCTION bijak_forbid_change();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS stock_no_truncate ON stock_movements');
        Schema::dropIfExists('stock_movements');
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('active'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A credit note line points at the invoice line it returns, so returns can never exceed what was sold. */
    public function up(): void
    {
        Schema::table('document_lines', function (Blueprint $table) {
            $table->foreignId('reference_line_id')->nullable()->constrained('document_lines');
        });
    }

    public function down(): void
    {
        Schema::table('document_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reference_line_id');
        });
    }
};

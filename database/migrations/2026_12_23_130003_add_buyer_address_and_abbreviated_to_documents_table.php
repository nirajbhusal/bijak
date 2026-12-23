<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Both columns are fixed at issue; the document guard keeps them from changing afterwards. */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('buyer_address')->nullable();
            $table->boolean('abbreviated')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['buyer_address', 'abbreviated']);
        });
    }
};

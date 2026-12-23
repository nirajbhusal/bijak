<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('owner');
            $table->boolean('active')->default(true);
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->string('print_layout')->default('a4');
        });
        // Fixed at issue like the rest of a bill: the document guard only lets the listed sync, print and cancel columns change.
        Schema::table('documents', function (Blueprint $table) {
            $table->string('payment_reference')->nullable();
            $table->string('payer_id')->nullable();
            $table->decimal('vat_refund_amount', 14, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn(['payment_reference', 'payer_id', 'vat_refund_amount']));
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn(['phone', 'print_layout']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'active']));
    }
};

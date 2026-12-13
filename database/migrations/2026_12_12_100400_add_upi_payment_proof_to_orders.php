<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual UPI payments: the shopper scans the store's UPI QR, pays, and uploads a
 * screenshot. An admin checks it against the bank statement and accepts or rejects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_proof')->nullable()->after('payment_reference');    // private disk path
            $table->string('payment_proof_hash', 64)->nullable()->after('payment_proof')->index(); // spots re-used screenshots
            $table->string('payment_note', 500)->nullable()->after('payment_proof_hash'); // rejection / refund note
            $table->timestamp('payment_verified_at')->nullable()->after('payment_note');
            $table->foreignId('payment_verified_by')->nullable()->after('payment_verified_at')->constrained('users')->nullOnDelete();
            $table->index('payment_status');
            $table->index('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_verified_by');
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['payment_reference']);
            $table->dropIndex(['payment_proof_hash']);
            $table->dropColumn(['payment_proof', 'payment_proof_hash', 'payment_note', 'payment_verified_at']);
        });
    }
};

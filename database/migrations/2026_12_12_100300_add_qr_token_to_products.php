<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permanent short code printed (as a QR) on each physical pack.
 * The QR points at /q/{token}, which redirects to the product's current page,
 * so stickers keep working even if the product is renamed or its slug changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('qr_token', 16)->nullable()->after('slug');
        });

        // Backfill existing products before enforcing uniqueness.
        DB::table('products')->whereNull('qr_token')->orderBy('id')->pluck('id')->each(
            fn ($id) => DB::table('products')->where('id', $id)->update(['qr_token' => Product::newQrToken()])
        );

        Schema::table('products', function (Blueprint $table) {
            $table->unique('qr_token');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Online payment gateway columns (Razorpay order / refund ids).
 * 2. Indexes for the queries the shop and admin actually run as data grows:
 *    catalog listing, order history, admin filters, dashboard date ranges, reviews.
 *    (Foreign keys are indexed automatically on MySQL; the composite indexes
 *    below also cover the leading foreign-key column on SQLite.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Which implementation took the payment: cod | manual | razorpay. Kept on the order so
            // changing UPI_DRIVER later never affects existing orders.
            $table->string('payment_gateway', 20)->nullable()->after('payment_method');
            $table->string('gateway_order_id', 64)->nullable()->unique()->after('payment_reference');
            $table->string('refund_reference', 64)->nullable()->after('payment_verified_by');
            $table->timestamp('refunded_at')->nullable()->after('refund_reference');

            $table->index(['user_id', 'status']);                         // My orders (+ status filter)
            $table->index('placed_at');                                   // admin date filter, dashboard trend
            $table->index(['payment_gateway', 'payment_status', 'placed_at'], 'orders_unpaid_lookup_index'); // expiry job
        });

        DB::table('orders')->whereNull('payment_gateway')->update([
            'payment_gateway' => DB::raw("CASE WHEN payment_method = 'upi' THEN 'manual' ELSE 'cod' END"),
        ]);

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['category_id', 'is_active']);                  // shop filtered by category
            $table->index(['is_active', 'avg_rating']);                   // top rated / rating sort
            $table->index('created_at');                                  // "newest" sort
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->index(['product_id', 'is_active', 'price']);          // price filter / sort, active variants
            $table->index('stock');                                       // low-stock report
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['product_id', 'is_approved', 'created_at']);   // product page reviews
            $table->index(['is_approved', 'created_at']);                 // home testimonials, admin list
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->index(['user_id', 'is_default']);
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);                     // paginated wishlist, newest first
        });

        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->index(['order_id', 'id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'created_at']);                        // admin customer list, dashboard count
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropIndex(['role', 'created_at']));
        Schema::table('order_status_histories', fn (Blueprint $t) => $t->dropIndex(['order_id', 'id']));
        Schema::table('wishlists', fn (Blueprint $t) => $t->dropIndex(['user_id', 'created_at']));
        Schema::table('addresses', fn (Blueprint $t) => $t->dropIndex(['user_id', 'is_default']));
        Schema::table('reviews', function (Blueprint $t) {
            $t->dropIndex(['product_id', 'is_approved', 'created_at']);
            $t->dropIndex(['is_approved', 'created_at']);
        });
        Schema::table('product_variants', function (Blueprint $t) {
            $t->dropIndex(['product_id', 'is_active', 'price']);
            $t->dropIndex(['stock']);
        });
        Schema::table('products', function (Blueprint $t) {
            $t->dropIndex(['category_id', 'is_active']);
            $t->dropIndex(['is_active', 'avg_rating']);
            $t->dropIndex(['created_at']);
        });
        Schema::table('categories', fn (Blueprint $t) => $t->dropIndex(['is_active', 'sort_order']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['user_id', 'status']);
            $t->dropIndex(['placed_at']);
            $t->dropIndex('orders_unpaid_lookup_index');
            $t->dropUnique(['gateway_order_id']);
            $t->dropColumn(['payment_gateway', 'gateway_order_id', 'refund_reference', 'refunded_at']);
        });
    }
};

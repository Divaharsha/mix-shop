<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Resources\VariantResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Aggregates numbers for the admin dashboard. Kept DB-agnostic
 * (no MySQL-only date functions) so it runs on SQLite too.
 */
class DashboardService
{
    public function summary(): array
    {
        $valid = fn () => Order::where('status', '!=', OrderStatus::Cancelled);
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        return [
            'revenue_total' => (float) $valid()->sum('total'),
            'revenue_month' => (float) $valid()->where('placed_at', '>=', $monthStart)->sum('total'),
            'orders_today' => Order::where('placed_at', '>=', $today)->count(),
            'orders_total' => Order::count(),
            'pending_orders' => Order::where('status', OrderStatus::Pending)->count(),
            'customers' => User::where('role', UserRole::Customer)->count(),
            'pending_cod_amount' => (float) $valid()->where('payment_method', 'cod')->where('payment_status', 'pending')->sum('total'),
            'upi_to_verify' => Order::where('payment_status', 'verifying')->count(),
            'average_order_value' => round((float) $valid()->avg('total'), 2),
            'reviews' => Review::count(),
        ];
    }

    public function ordersByStatus(): array
    {
        $counts = Order::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        return collect(OrderStatus::values())->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();
    }

    /** Revenue and orders for each of the last N days (zero-filled). */
    public function salesTrend(int $days = 14): array
    {
        $from = Carbon::today()->subDays($days - 1);
        $orders = Order::where('status', '!=', OrderStatus::Cancelled)
            ->where('placed_at', '>=', $from)
            ->get(['placed_at', 'total']);

        $grouped = $orders->groupBy(fn ($o) => $o->placed_at->toDateString());

        return collect(range(0, $days - 1))->map(function ($i) use ($from, $grouped) {
            $date = $from->copy()->addDays($i)->toDateString();
            $rows = $grouped->get($date, collect());

            return ['date' => $date, 'revenue' => round((float) $rows->sum('total'), 2), 'orders' => $rows->count()];
        })->all();
    }

    public function topProducts(int $limit = 5): array
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled))
            ->selectRaw('product_id, SUM(quantity) as qty, SUM(line_total) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit($limit)
            ->with('product:id,name,slug')
            ->get()
            ->map(fn ($row) => [
                'product_id' => $row->product_id,
                'name' => $row->product?->name,
                'quantity' => (int) $row->qty,
                'revenue' => (float) $row->revenue,
            ])->all();
    }

    public function lowStock(): array
    {
        return ProductVariant::with('product:id,name,slug')
            ->where('is_active', true)
            ->where('stock', '<=', VariantResource::LOW_STOCK)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->orderBy('stock')->limit(10)->get()
            ->map(fn ($v) => [
                'variant_id' => $v->id, 'sku' => $v->sku, 'label' => $v->label, 'stock' => $v->stock,
                'product_id' => $v->product_id, 'name' => $v->product?->name,
            ])->all();
    }
}

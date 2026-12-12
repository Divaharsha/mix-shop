<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Admin\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): JsonResponse
    {
        return response()->json([
            'summary' => $dashboard->summary(),
            'orders_by_status' => $dashboard->ordersByStatus(),
            'sales_trend' => $dashboard->salesTrend(),
            'top_products' => $dashboard->topProducts(),
            'low_stock' => $dashboard->lowStock(),
            'recent_orders' => OrderResource::collection(
                Order::with('user')->withCount('items')->latest('id')->limit(8)->get()
            ),
        ]);
    }
}

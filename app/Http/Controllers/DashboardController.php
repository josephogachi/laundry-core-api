<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Check if the user is a Super Admin (from the Spatie roles we seeded)
        $isSuperAdmin = $user->hasRole('Super Admin');

        // If not a Super Admin, restrict data to their specific branch
        $branchId = $isSuperAdmin ? $request->input('branch_id') : $user->branch_id;

        $query = Order::query();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        // 1. Core Metrics
        $activeOrdersCount = (clone $query)->whereNotIn('status', ['delivered', 'cancelled'])->count();

        $todayRevenue = (clone $query)
            ->where('payment_status', 'paid')
            ->whereDate('created_at', $today)
            ->sum('total_amount');

        $monthRevenue = (clone $query)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $thisMonth)
            ->sum('total_amount');

        // 2. Orders Grouped by Status
        $ordersByStatus = (clone $query)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        // 3. Recent Orders List
        $recentOrders = (clone $query)
            ->with(['customer', 'branch'])
            ->latest()
            ->take(5)
            ->get();

        // 4. Branch Performance (Only calculate if Super Admin is viewing all branches)
        $branchPerformance = [];
        if ($isSuperAdmin && !$branchId) {
            $branchPerformance = Branch::withCount(['orders' => function($q) use ($thisMonth) {
                $q->where('created_at', '>=', $thisMonth);
            }])
            ->withSum(['orders as total_revenue' => function($q) use ($thisMonth) {
                $q->where('payment_status', 'paid')->where('created_at', '>=', $thisMonth);
            }], 'total_amount')
            ->get();
        }

        return response()->json([
            'metrics' => [
                'active_orders' => $activeOrdersCount,
                'today_revenue' => $todayRevenue,
                'month_revenue' => $monthRevenue,
            ],
            'orders_by_status' => $ordersByStatus,
            'recent_orders' => $recentOrders,
            'branch_performance' => $branchPerformance
        ]);
    }
}
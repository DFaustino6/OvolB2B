<?php

namespace App\Actions\Dashboard;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

readonly class GetDashboardStatsAction
{
    public function handle(): array
    {
        $totalRevenue   = Order::whereNotIn('status', ['draft', 'cancelled'])->sum('total');
        $pendingOrders  = Order::whereIn('status', ['submitted', 'approved', 'preparing'])->count();
        $totalCustomers = Customer::count();
        $totalProducts  = Product::where('is_active', true)->count();

        $lastOrders = Order::with(['customer', 'orderStatus'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($o) => [
                'id'           => $o->id,
                'customer'     => $o->customer?->name,
                'total'        => number_format((float) $o->total, 2, '.', ''),
                'status'       => $o->status->value,
                'status_label' => $o->orderStatus?->label ?? $o->status->value,
                'created_at'   => $o->created_at->format('d/m/Y H:i'),
            ]);

        $lastCustomers = Customer::with('companies')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($c) => [
                'id'         => $c->id,
                'name'       => $c->name,
                'email'      => $c->email,
                'company'    => $c->companies->first()?->name,
                'created_at' => $c->created_at->format('d/m/Y'),
            ]);

        $bestsellers = OrderItem::select('product_id')
            ->selectRaw('SUM(quantity) as total_sold')
            ->selectRaw('SUM(row_total) as total_revenue')
            ->with('product:entity_id,sku,name')
            ->whereHas('order', fn($q) => $q->whereNotIn('status', ['draft', 'cancelled']))
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get()
            ->map(fn($item) => [
                'product_id'    => $item->product_id,
                'sku'           => $item->product?->sku,
                'name'          => $item->product?->name,
                'total_sold'    => (int) $item->total_sold,
                'total_revenue' => number_format((float) $item->total_revenue, 2, '.', ''),
            ]);

        return [
            'total_revenue'   => number_format((float) $totalRevenue, 2, '.', ''),
            'pending_orders'  => $pendingOrders,
            'total_customers' => $totalCustomers,
            'total_products'  => $totalProducts,
            'last_orders'     => $lastOrders,
            'last_customers'  => $lastCustomers,
            'bestsellers'     => $bestsellers,
        ];
    }
}

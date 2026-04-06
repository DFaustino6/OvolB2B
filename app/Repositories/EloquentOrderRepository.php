<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    private function withRelations()
    {
        return Order::with([
            'customer.companies.group',
            'items.product',
            'statusHistory',
            'orderStatus',
        ]);
    }

    public function findById(int $id): Order
    {
        return Order::findOrFail($id);
    }

    public function findByIdWithRelations(int $id): Order
    {
        return $this->withRelations()->findOrFail($id);
    }

    public function listForCustomer(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->withRelations()
            ->where('customer_id', $customerId)
            ->latest()
            ->paginate($perPage);
    }

    public function listAll(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->withRelations()->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        return $query->paginate($perPage);
    }

    public function create(array $data): Order
    {
        return Order::create(array_merge($data, ['status' => 'draft']));
    }

    public function addItems(Order $order, array $lines): void
    {
        $order->items()->createMany($lines);
    }

    public function updateStatus(Order $order, string $status): void
    {
        $order->update(['status' => $status]);
    }

    public function recordStatusHistory(int $orderId, string $status): void
    {
        OrderStatusHistory::create([
            'order_id' => $orderId,
            'status'   => $status,
        ]);
    }
}

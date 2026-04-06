<?php

namespace App\Repositories\Contracts;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function findById(int $id): Order;

    /** Full eager-loaded order (items, customer, history). */
    public function findByIdWithRelations(int $id): Order;

    /** Paginated list for a specific customer. */
    public function listForCustomer(int $customerId, int $perPage = 15): LengthAwarePaginator;

    /** Paginated admin list with optional status filter. */
    public function listAll(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): Order;

    /** Attach line items to an existing order. */
    public function addItems(Order $order, array $lines): void;

    public function updateStatus(Order $order, string $status): void;

    public function recordStatusHistory(int $orderId, string $status): void;
}

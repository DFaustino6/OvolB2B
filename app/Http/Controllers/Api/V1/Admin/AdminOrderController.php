<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Order\UpdateOrderStatusAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function __construct(
        private readonly OrderRepositoryInterface  $orderRepository,
        private readonly UpdateOrderStatusAction   $updateOrderStatusAction,
    ) {}

    public function index(Request $request)
    {
        return OrderResource::collection(
            $this->orderRepository->listAll(
                filters: $request->only(['status', 'customer_id']),
                perPage: 20,
            )
        );
    }

    public function show(int $id)
    {
        return new OrderResource($this->orderRepository->findByIdWithRelations($id));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id)
    {
        $order = $this->orderRepository->findByIdWithRelations($id);

        $updated = $this->updateOrderStatusAction->handle($order, OrderStatus::from($request->validated()['status']));

        return new OrderResource($updated);
    }
}

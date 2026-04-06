<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Order\CreateOrderAction;
use App\Actions\Order\ReorderAction;
use App\Actions\Order\SubmitOrderAction;
use App\Data\OrderData;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly CreateOrderAction        $createOrderAction,
        private readonly SubmitOrderAction        $submitOrderAction,
        private readonly ReorderAction            $reorderAction,
    ) {}

    public function index(Request $request)
    {
        $customer = $request->user();

        return OrderResource::collection(
            $this->orderRepository->listForCustomer($customer->id)
        );
    }

    public function show(Request $request, int $id)
    {
        $order    = $this->orderRepository->findByIdWithRelations($id);
        $customer = $request->user();

        if ($order->customer_id !== $customer->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return new OrderResource($order);
    }

    public function store(StoreOrderRequest $request)
    {
        $order = $this->createOrderAction->handle(
            customer: $request->user(),
            data:     OrderData::fromRequest($request),
        );

        return (new OrderResource(
            $this->orderRepository->findByIdWithRelations($order->id)
        ))->response()->setStatusCode(201);
    }

    public function submit(Request $request, int $id)
    {
        $order    = $this->orderRepository->findById($id);
        $order->load('items.product');

        $submitted = $this->submitOrderAction->handle($order, $request->user());

        return new OrderResource($submitted);
    }

    public function reorder(Request $request, int $id)
    {
        $original = $this->orderRepository->findByIdWithRelations($id);

        $draft = $this->reorderAction->handle($original, $request->user());

        return (new OrderResource(
            $this->orderRepository->findByIdWithRelations($draft->id)
        ))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, int $id): Response
    {
        $order    = $this->orderRepository->findById($id);
        $customer = $request->user();

        if ($order->customer_id !== $customer->id) {
            abort(403, 'Forbidden.');
        }

        if ($order->status !== OrderStatus::Draft) {
            abort(422, 'Only draft orders can be cancelled.');
        }

        $order->delete();

        return response()->noContent();
    }
}
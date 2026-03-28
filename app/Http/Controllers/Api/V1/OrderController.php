<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PriceListItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class OrderController extends Controller
{
    private function orderWithRelations()
    {
        return Order::with(['customer.user', 'customer.group', 'items.product', 'statusHistory.orderStatus', 'orderStatus']);
    }

    public function index(Request $request)
    {
        $user  = $request->user();
        $query = $this->orderWithRelations();

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->customer->id);
        }

        return OrderResource::collection($query->latest()->paginate(15));
    }

    public function show(Request $request, int $id)
    {
        $order = $this->orderWithRelations()->findOrFail($id);

        if ($request->user()->isCustomer() && $order->customer_id !== $request->user()->customer->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return new OrderResource($order);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,entity_id',
            'items.*.quantity'   => 'required|integer|min:1',
            'notes'              => 'nullable|string',
        ]);

        if ($request->user()->isAdmin()) {
            return response()->json(['message' => 'Only customers can create orders.'], 403);
        }

        $customer = $request->user()->customer;
        $groupId  = $customer->customer_group_id;

        $order = DB::transaction(function () use ($request, $customer, $groupId) {
            $total = 0;
            $lines = [];

            foreach ($request->items as $line) {
                $product = Product::findOrFail($line['product_id']);

                $priceItem = PriceListItem::where('product_id', $product->entity_id)
                    ->where('customer_group_id', $groupId)
                    ->first();

                $price    = $priceItem ? $priceItem->price : $product->base_price;
                $rowTotal = $price * $line['quantity'];
                $total   += $rowTotal;

                $lines[] = [
                    'product_id' => $product->entity_id,
                    'quantity'   => $line['quantity'],
                    'price'      => $price,
                    'row_total'  => $rowTotal,
                ];
            }

            $order = Order::create([
                'customer_id' => $customer->id,
                'status'      => 'draft',
                'total'       => $total,
                'notes'       => $request->notes,
            ]);

            $order->items()->createMany($lines);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => 'draft',
            ]);

            return $order;
        });

        return (new OrderResource($order->load(['customer.user', 'customer.group', 'items.product', 'statusHistory', 'orderStatus'])))->response()->setStatusCode(201);
    }

    public function submit(Request $request, int $id)
    {
        if ($request->user()->isAdmin()) {
            return response()->json(['message' => 'Only customers can submit orders.'], 403);
        }

        $order    = Order::with('items.product')->findOrFail($id);
        $customer = $request->user()->customer;

        if ($order->customer_id !== $customer->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($order->status !== 'draft') {
            return response()->json(['message' => 'Only draft orders can be submitted.'], 422);
        }

        try {
            DB::transaction(function () use ($order) {
                $productIds = $order->items->pluck('product_id');
                $products   = Product::whereIn('entity_id', $productIds)->lockForUpdate()->get()->keyBy('entity_id');

                foreach ($order->items as $item) {
                    $product = $products[$item->product_id];
                    if ($product->qty < $item->quantity) {
                        throw new \Exception(
                            "Insufficient stock for product {$product->sku}. Available: {$product->qty}."
                        );
                    }
                }

                foreach ($order->items as $item) {
                    $product = $products[$item->product_id];
                    $newQty  = $product->qty - $item->quantity;
                    $product->update([
                        'qty'         => $newQty,
                        'is_in_stock' => $newQty > 0,
                    ]);
                }

                $order->update(['status' => 'submitted']);

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status'   => 'submitted',
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new OrderResource($order->load(['customer.user', 'customer.group', 'items.product', 'statusHistory']));
    }

    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status' => 'required|in:approved,preparing,shipped,cancelled',
        ]);

        $order   = $this->orderWithRelations()->findOrFail($id);
        $allowed = $this->allowedTransitions($order->status);

        if (!in_array($request->status, $allowed)) {
            return response()->json([
                'message' => "Cannot transition from '{$order->status}' to '{$request->status}'.",
            ], 422);
        }

        DB::transaction(function () use ($order, $request) {
            if ($request->status === 'cancelled' && in_array($order->status, ['submitted', 'approved', 'preparing'])) {
                foreach ($order->items as $item) {
                    $newQty = $item->product->qty + $item->quantity;
                    $item->product->update([
                        'qty'         => $newQty,
                        'is_in_stock' => $newQty > 0,
                    ]);
                }
            }

            $order->update(['status' => $request->status]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => $request->status,
            ]);
        });

        $order->load(['statusHistory.orderStatus', 'orderStatus', 'items.product']);

        Redis::publish('order.status.updated', json_encode([
            'order_id'     => $order->id,
            'status'       => $order->status,
            'status_label' => $order->orderStatus->label,
            'customer_id'  => $order->customer_id,
        ]));

        return new OrderResource($order);
    }

    private function allowedTransitions(string $current): array
    {
        return match($current) {
            'submitted' => ['approved', 'cancelled'],
            'approved'  => ['preparing', 'cancelled'],
            'preparing' => ['shipped', 'cancelled'],
            default     => [],
        };
    }
}
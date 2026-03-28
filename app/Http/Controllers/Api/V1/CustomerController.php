<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerController extends Controller
{

    public function index()
    {
        $customers = Customer::with(['user', 'group'])->paginate(15);

        return CustomerResource::collection($customers);
    }

    public function show(int $id)
    {
        $customer = Customer::with(['user', 'group'])->findOrFail($id);

        return new CustomerResource($customer);
    }


    public function store(Request $request)
    {
        $request->validate([
            'name'              => 'required|string',
            'email'             => 'required|email|unique:users,email',
            'customer_group_id' => 'required|exists:customer_groups,id',
            'credit_limit'      => 'required|numeric|min:0',
            'payment_days'      => 'required|integer|min:0',
        ]);

        $password = Str::random(12);

        $customer = DB::transaction(function () use ($request, $password) {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => $password,
                'role'     => 'customer',
            ]);

            return Customer::create([
                'user_id'           => $user->id,
                'customer_group_id' => $request->customer_group_id,
                'credit_limit'      => $request->credit_limit,
                'payment_days'      => $request->payment_days,
            ]);
        });

        $customer->load(['user', 'group']);

        return response()->json([
            'customer'           => new CustomerResource($customer),
            'generated_password' => $password,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $customer = Customer::with(['user', 'group'])->findOrFail($id);

        $request->validate([
            'customer_group_id' => 'sometimes|exists:customer_groups,id',
            'credit_limit'      => 'sometimes|numeric|min:0',
            'payment_days'      => 'sometimes|integer|min:0',
        ]);

        $customer->update($request->only(['customer_group_id', 'credit_limit', 'payment_days']));

        return new CustomerResource($customer->fresh(['user', 'group']));
    }
}
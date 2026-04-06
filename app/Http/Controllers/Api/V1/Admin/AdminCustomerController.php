<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Customer\CreateCustomerAction;
use App\Actions\Customer\UpdateCustomerAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Mail\CustomerCreatedMail;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;

class AdminCustomerController extends Controller
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly CreateCustomerAction        $createCustomer,
        private readonly UpdateCustomerAction        $updateCustomer,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Customer::class);

        $customers = $this->customerRepository->listAll(15);

        return CustomerResource::collection($customers);
    }

    public function show(int $id): CustomerResource
    {
        $customer = $this->customerRepository->findById($id);

        $this->authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        $validated = $request->validated();

        $result = $this->createCustomer->handle(
            array_intersect_key($validated, array_flip(['first_name', 'last_name', 'email'])),
            (int) $validated['company_id'],
        );

        Mail::to($result->customer->email)
            ->queue(new CustomerCreatedMail($result->customer, $result->plainPassword));

        return (new CustomerResource($result->customer))->response()->setStatusCode(201);
    }

    public function update(UpdateCustomerRequest $request, int $id): CustomerResource
    {
        $customer = $this->customerRepository->findById($id);

        $this->authorize('update', $customer);

        $updated = $this->updateCustomer->handle($customer, $request->validated());

        return new CustomerResource($updated);
    }

    public function destroy(int $id): Response
    {
        $customer = $this->customerRepository->findById($id);

        $this->authorize('delete', $customer);

        $this->customerRepository->delete($customer);

        return response()->noContent();
    }
}

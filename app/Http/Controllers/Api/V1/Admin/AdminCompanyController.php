<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Company\CreateCompanyAction;
use App\Actions\Company\UpdateCompanyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class AdminCompanyController extends Controller
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository,
        private readonly CreateCompanyAction        $createCompany,
        private readonly UpdateCompanyAction        $updateCompany,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Company::class);

        return CompanyResource::collection($this->companyRepository->listAll(15));
    }

    public function show(int $id): CompanyResource
    {
        $company = $this->companyRepository->findById($id);

        $this->authorize('view', $company);

        return new CompanyResource($company);
    }

    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $this->authorize('create', Company::class);

        $validated = $request->validated();

        $company = $this->createCompany->handle(
            Arr::only($validated, ['name', 'nif', 'street', 'city', 'postcode', 'telephone', 'country_id', 'customer_group_id']),
            Arr::only($validated, ['credit_limit', 'payment_days']),
        );

        return (new CompanyResource($company))->response()->setStatusCode(201);
    }

    public function update(UpdateCompanyRequest $request, int $id): CompanyResource
    {
        $company = $this->companyRepository->findById($id);

        $this->authorize('update', $company);

        $updated = $this->updateCompany->handle($company, $request->validated());

        return new CompanyResource($updated);
    }

    public function updateStatus(Request $request, int $id): CompanyResource
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $company = $this->companyRepository->findById($id);

        $this->authorize('update', $company);

        $company->update(['status' => $request->status]);

        return new CompanyResource($company->fresh(['group', 'country', 'credit']));
    }

    public function destroy(int $id): Response
    {
        $company = $this->companyRepository->findById($id);

        $this->authorize('delete', $company);

        $company->delete();

        return response()->noContent();
    }
}

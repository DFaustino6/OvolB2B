<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $customer = $request->user();
        $company  = $customer->company();

        if (! $company) {
            return response()->json(['data' => []]);
        }

        $users = $company->customers()->orderBy('first_name')->get();

        return response()->json(['data' => CustomerResource::collection($users)]);
    }
}

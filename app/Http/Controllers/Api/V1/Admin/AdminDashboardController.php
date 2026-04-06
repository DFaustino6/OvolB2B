<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Dashboard\GetDashboardStatsAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly GetDashboardStatsAction $getDashboardStatsAction,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json($this->getDashboardStatsAction->handle());
    }
}

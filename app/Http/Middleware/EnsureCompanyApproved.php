<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user();

        // Only applies to customers (not admin guard)
        if (! $customer || ! method_exists($customer, 'companies')) {
            return $next($request);
        }

        $company = $customer->companies()->first();

        if ($company && $company->status !== 'approved') {
            return response()->json([
                'message' => 'A sua empresa ainda não foi aprovada. Contacte o administrador.',
            ], 403);
        }

        return $next($request);
    }
}

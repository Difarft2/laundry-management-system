<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Services\Employee\EmployeeDashboardService;
use Illuminate\Http\JsonResponse;

/**
 * Dashboard Karyawan. Domain Employee Experience — terpisah dari V1.
 * Otorisasi dilakukan lewat middleware permission di rute.
 */
final class EmployeeDashboardController extends Controller
{
    public function __invoke(EmployeeDashboardService $service): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $service->metrics(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuickAddEmployeeRequest;
use App\Models\Position;
use App\Models\WorkUnit;
use App\Services\EmployeeQuickAddService;
use Illuminate\Http\JsonResponse;

class EmployeeQuickAddController extends Controller
{
    public function __construct(private EmployeeQuickAddService $quickAddService) {}

    public function __invoke(QuickAddEmployeeRequest $request): JsonResponse
    {
        $employeeData = $this->quickAddService->quickAdd($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Pegawai berhasil ditambahkan ke Master Data Pegawai.',
            'data' => $employeeData,
        ], 201);
    }

    public function meta(): JsonResponse
    {
        return response()->json([
            'positions' => Position::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'workUnits' => WorkUnit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}

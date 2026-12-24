<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
            'unlinked' => ['nullable', 'boolean'],
            'include_id' => ['nullable', 'integer', 'exists:employees,id'],
        ]);

        $term = trim($validated['q']);
        $includeId = isset($validated['include_id']) ? (int) $validated['include_id'] : null;

        $employees = Employee::query()
            ->with(['position:id,name', 'workUnit:id,name'])
            ->where('is_active', true)
            ->when((bool) ($validated['unlinked'] ?? false), function ($query) use ($includeId): void {
                $query->where(function ($employees) use ($includeId): void {
                    $employees->whereDoesntHave('user');
                    if ($includeId) {
                        $employees->orWhereKey($includeId);
                    }
                });
            })
            ->where(function ($query) use ($term): void {
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('nip', 'like', '%'.$term.'%');
            })
            ->orderBy('name')
            ->limit(12)
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
                'nip' => $employee->nip,
                'position' => $employee->position?->name ?? '-',
                'unit' => $employee->workUnit?->name ?? '-',
            ]);

        return response()->json(['data' => $employees]);
    }
}

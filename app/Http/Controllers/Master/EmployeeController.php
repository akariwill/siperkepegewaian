<?php

namespace App\Http\Controllers\Master;

use App\Enums\EmploymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEmployeeRequest;
use App\Models\Employee;
use App\Models\Position;
use App\Models\WorkUnit;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $employeeService) {}

    public function index(Request $request): View
    {
        $employees = Employee::query()->with(['position', 'workUnit', 'user'])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($x) => $x->where('name', 'like', '%'.$request->search.'%')->orWhere('nip', 'like', '%'.$request->search.'%')))
            ->when($request->filled('work_unit_id'), fn ($q) => $q->where('work_unit_id', $request->integer('work_unit_id')))
            ->when($request->filled('position_id'), fn ($q) => $q->where('position_id', $request->integer('position_id')))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->when($request->input('account') === 'none', fn ($q) => $q->whereDoesntHave('user'))
            ->when($request->input('account') === 'active', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('is_active',true)))
            ->when($request->input('account') === 'inactive', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('is_active',false)))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'employeeTotal'=>Employee::count(),
            'employeeActive'=>Employee::where('is_active',true)->count(),
            'employeeWithoutAccount'=>Employee::whereDoesntHave('user')->count(),
            'positions' => Position::query()->where('is_active', true)->orderBy('name')->get(),
            'workUnits' => WorkUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Employee $employee): View
    {
        return view('employees.show', ['employee' => $employee->load(['position', 'workUnit', 'user', 'proposals.proposalType', 'performanceAssessments', 'assessmentsGiven'])]);
    }

    public function create(): View { return $this->form(new Employee()); }

    public function store(SaveEmployeeRequest $request): RedirectResponse
    {
        $employee = $this->employeeService->create($request->validated(), $request->user());
        return redirect()->route('master.employees.show', $employee)->with('status', 'Data pegawai ditambahkan.');
    }

    public function edit(Employee $employee): View { return $this->form($employee); }

    public function update(SaveEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->employeeService->update($employee, $request->validated(), $request->user());
        return redirect()->route('master.employees.show', $employee)->with('status', 'Data pegawai diperbarui.');
    }

    public function destroy(Employee $employee, Request $request): RedirectResponse
    {
        try {
            $this->employeeService->delete($employee, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('master.employees.index')->with('status', 'Data pegawai dihapus.');
    }

    private function form(Employee $employee): View
    {
        return view('employees.form', [
            'employee' => $employee,
            'statuses' => EmploymentStatus::cases(),
            'positions' => Position::query()->where('is_active', true)->orderBy('name')->get(),
            'workUnits' => WorkUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}

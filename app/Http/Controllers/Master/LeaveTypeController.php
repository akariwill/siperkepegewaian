<?php

namespace App\Http\Controllers\Master;

use App\Enums\DayBasis;
use App\Enums\EmploymentStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    public function __construct(private AuditService $audit) {}
    public function index(): View { return view('master.simple-index', ['title' => 'Jenis Cuti', 'items' => LeaveType::query()->orderBy('employment_status')->orderBy('name')->paginate(20), 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'employment_status' => 'Status Pegawai', 'max_days' => 'Maks. Hari', 'day_basis' => 'Perhitungan', 'is_active' => 'Aktif'], 'routeBase' => 'master.leave-types']); }
    public function create(): View { return $this->form(new LeaveType()); }
    public function store(Request $request): RedirectResponse { $item = LeaveType::query()->create($this->validateData($request)); $this->audit->record('master.leave_type.created', $item); return redirect()->route('master.leave-types.index')->with('status', 'Jenis cuti ditambahkan.'); }
    public function edit(LeaveType $leaveType): View { return $this->form($leaveType); }
    public function update(Request $request, LeaveType $leaveType): RedirectResponse { $old = $leaveType->toArray(); $leaveType->update($this->validateData($request, $leaveType)); $this->audit->record('master.leave_type.updated', $leaveType, $old, $leaveType->fresh()->toArray()); return redirect()->route('master.leave-types.index')->with('status', 'Jenis cuti diperbarui.'); }
    private function form(LeaveType $item): View { return view('master.simple-form', ['title' => 'Jenis Cuti', 'item' => $item, 'routeBase' => 'master.leave-types', 'fields' => [['name' => 'code', 'label' => 'Kode', 'required' => true], ['name' => 'name', 'label' => 'Nama', 'required' => true], ['name' => 'employment_status', 'label' => 'Status Pegawai', 'type' => 'select', 'options' => collect(EmploymentStatus::cases())->mapWithKeys(fn ($v) => [$v->value => $v->label()]), 'required' => true], ['name' => 'max_days', 'label' => 'Maksimum Hari', 'type' => 'number'], ['name' => 'day_basis', 'label' => 'Dasar Perhitungan', 'type' => 'select', 'options' => collect(DayBasis::cases())->mapWithKeys(fn ($v) => [$v->value => $v->label()]), 'required' => true], ['name' => 'notes', 'label' => 'Catatan', 'type' => 'textarea'], ['name' => 'is_active', 'label' => 'Status', 'type' => 'boolean']]]); }
    private function validateData(Request $request, ?LeaveType $item = null): array { return $request->validate(['code' => ['required', 'string', 'max:40', 'unique:leave_types,code,'.($item?->id ?? 'NULL')], 'name' => ['required', 'string', 'max:255'], 'employment_status' => ['required', 'in:pns,pppk'], 'max_days' => ['nullable', 'integer', 'min:1', 'max:366'], 'day_basis' => ['required', 'in:working_days,calendar_days'], 'notes' => ['nullable', 'string', 'max:3000'], 'is_active' => ['required', 'boolean']]); }
}

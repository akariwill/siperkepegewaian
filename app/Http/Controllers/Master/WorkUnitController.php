<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\WorkUnit;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkUnitController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        return view('master.simple-index', [
            'title' => 'Unit Kerja',
            'items' => WorkUnit::query()->with('parent')->orderBy('name')->paginate(20),
            'columns' => ['code' => 'Kode', 'name' => 'Nama', 'type' => 'Jenis', 'parent.name' => 'Induk', 'is_active' => 'Aktif'],
            'routeBase' => 'master.work-units',
        ]);
    }

    public function create(): View { return $this->form(new WorkUnit()); }

    public function store(Request $request): RedirectResponse
    {
        $item = WorkUnit::query()->create($this->validateData($request));
        $this->audit->record('master.work_unit.created', $item);
        return redirect()->route('master.work-units.index')->with('status', 'Unit kerja ditambahkan.');
    }

    public function edit(WorkUnit $workUnit): View { return $this->form($workUnit); }

    public function update(Request $request, WorkUnit $workUnit): RedirectResponse
    {
        $old = $workUnit->toArray();
        $workUnit->update($this->validateData($request, $workUnit));
        $this->audit->record('master.work_unit.updated', $workUnit, $old, $workUnit->fresh()->toArray());
        return redirect()->route('master.work-units.index')->with('status', 'Unit kerja diperbarui.');
    }

    private function form(WorkUnit $item): View
    {
        return view('master.simple-form', [
            'title' => 'Unit Kerja',
            'item' => $item,
            'routeBase' => 'master.work-units',
            'fields' => [
                ['name' => 'code', 'label' => 'Kode', 'required' => true],
                ['name' => 'name', 'label' => 'Nama', 'required' => true],
                ['name' => 'type', 'label' => 'Jenis', 'required' => true],
                ['name' => 'parent_id', 'label' => 'Unit Induk', 'type' => 'select', 'options' => WorkUnit::query()->whereKeyNot($item->id)->orderBy('name')->pluck('name', 'id')],
                ['name' => 'is_active', 'label' => 'Status', 'type' => 'boolean'],
            ],
        ]);
    }

    private function validateData(Request $request, ?WorkUnit $item = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:work_units,code,'.($item?->id ?? 'NULL')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:50'],
            'parent_id' => ['nullable', 'exists:work_units,id', 'not_in:'.($item?->id ?? 0)],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}

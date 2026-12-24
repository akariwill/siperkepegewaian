<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View { return view('master.simple-index', ['title' => 'Jabatan', 'items' => Position::query()->orderBy('name')->paginate(20), 'columns' => ['code' => 'Kode', 'name' => 'Nama', 'level' => 'Jenjang', 'is_active' => 'Aktif'], 'routeBase' => 'master.positions']); }
    public function create(): View { return $this->form(new Position()); }
    public function store(Request $request): RedirectResponse { $item = Position::query()->create($this->validateData($request)); $this->audit->record('master.position.created', $item); return redirect()->route('master.positions.index')->with('status', 'Jabatan ditambahkan.'); }
    public function edit(Position $position): View { return $this->form($position); }
    public function update(Request $request, Position $position): RedirectResponse { $old = $position->toArray(); $position->update($this->validateData($request, $position)); $this->audit->record('master.position.updated', $position, $old, $position->fresh()->toArray()); return redirect()->route('master.positions.index')->with('status', 'Jabatan diperbarui.'); }
    private function form(Position $item): View { return view('master.simple-form', ['title' => 'Jabatan', 'item' => $item, 'routeBase' => 'master.positions', 'fields' => [['name' => 'code', 'label' => 'Kode', 'required' => true], ['name' => 'name', 'label' => 'Nama', 'required' => true], ['name' => 'level', 'label' => 'Jenjang'], ['name' => 'is_active', 'label' => 'Status', 'type' => 'boolean']]]); }
    private function validateData(Request $request, ?Position $item = null): array { return $request->validate(['code' => ['required', 'string', 'max:30', 'unique:positions,code,'.($item?->id ?? 'NULL')], 'name' => ['required', 'string', 'max:255'], 'level' => ['nullable', 'string', 'max:50'], 'is_active' => ['required', 'boolean']]); }
}

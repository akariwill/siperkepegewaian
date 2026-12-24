<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(private AuditService $audit) {}
    public function index(): View { return view('master.simple-index', ['title' => 'Hari Libur', 'items' => Holiday::query()->orderByDesc('holiday_date')->paginate(20), 'columns' => ['holiday_date' => 'Tanggal', 'name' => 'Keterangan'], 'routeBase' => 'master.holidays']); }
    public function create(): View { return $this->form(new Holiday()); }
    public function store(Request $request): RedirectResponse { $item = Holiday::query()->create($this->validateData($request)); $this->audit->record('master.holiday.created', $item); return redirect()->route('master.holidays.index')->with('status', 'Hari libur ditambahkan.'); }
    public function edit(Holiday $holiday): View { return $this->form($holiday); }
    public function update(Request $request, Holiday $holiday): RedirectResponse { $old = $holiday->toArray(); $holiday->update($this->validateData($request, $holiday)); $this->audit->record('master.holiday.updated', $holiday, $old, $holiday->fresh()->toArray()); return redirect()->route('master.holidays.index')->with('status', 'Hari libur diperbarui.'); }
    private function form(Holiday $item): View { return view('master.simple-form', ['title' => 'Hari Libur', 'item' => $item, 'routeBase' => 'master.holidays', 'fields' => [['name' => 'holiday_date', 'label' => 'Tanggal', 'type' => 'date', 'required' => true], ['name' => 'name', 'label' => 'Keterangan', 'required' => true]]]); }
    private function validateData(Request $request, ?Holiday $item = null): array { return $request->validate(['holiday_date' => ['required', 'date', 'unique:holidays,holiday_date,'.($item?->id ?? 'NULL')], 'name' => ['required', 'string', 'max:255']]); }
}

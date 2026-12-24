<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PromotionPeriod;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromotionPeriodController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        return view('master.simple-index', [
            'title' => 'Periode Kenaikan Pangkat',
            'items' => PromotionPeriod::query()->orderBy('month_number')->paginate(20),
            'columns' => ['month_number' => 'Bulan Ke-', 'name' => 'Nama Periode', 'is_active' => 'Aktif'],
            'routeBase' => 'master.promotion-periods',
        ]);
    }

    public function create(): View
    {
        return $this->form(new PromotionPeriod(['is_active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = PromotionPeriod::query()->create($this->validateData($request));
        $this->audit->record('master.promotion_period.created', $item);

        return redirect()->route('master.promotion-periods.index')->with('status', 'Periode kenaikan pangkat ditambahkan.');
    }

    public function edit(PromotionPeriod $promotionPeriod): View
    {
        return $this->form($promotionPeriod);
    }

    public function update(Request $request, PromotionPeriod $promotionPeriod): RedirectResponse
    {
        $old = $promotionPeriod->toArray();
        $promotionPeriod->update($this->validateData($request, $promotionPeriod));
        $this->audit->record('master.promotion_period.updated', $promotionPeriod, $old, $promotionPeriod->fresh()->toArray());

        return redirect()->route('master.promotion-periods.index')->with('status', 'Periode kenaikan pangkat diperbarui.');
    }

    private function form(PromotionPeriod $item): View
    {
        $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [
            $month => now()->setMonth($month)->locale('id')->translatedFormat('F'),
        ])->all();

        return view('master.simple-form', [
            'title' => 'Periode Kenaikan Pangkat',
            'item' => $item,
            'routeBase' => 'master.promotion-periods',
            'fields' => [
                ['name' => 'month_number', 'label' => 'Bulan', 'type' => 'select', 'options' => $months, 'required' => true],
                ['name' => 'name', 'label' => 'Nama Periode', 'required' => true],
                ['name' => 'is_active', 'label' => 'Status', 'type' => 'boolean', 'required' => true],
            ],
        ]);
    }

    private function validateData(Request $request, ?PromotionPeriod $item = null): array
    {
        return $request->validate([
            'month_number' => ['required', 'integer', 'between:1,12', Rule::unique('promotion_periods')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}

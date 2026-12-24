<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Proposal;
use App\Models\ProposalType;
use App\Models\User;
use App\Models\WorkUnit;
use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.index', [
            'proposals' => $this->query($request)->paginate(25)->withQueryString(),
            'types' => ProposalType::query()->orderBy('name')->get(),
            'units' => WorkUnit::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedEmployee' => $request->filled('employee_id')
                ? Employee::query()->with(['position', 'workUnit'])->find($request->integer('employee_id'))
                : null,
            'officials' => User::query()->where('role', UserRole::PejabatBerwenang->value)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->get();
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor', 'NIP', 'Pegawai', 'Unit Asal', 'Jenis', 'Subjek', 'Status', 'Petugas', 'Tanggal Diajukan', 'Tanggal Selesai', 'Hasil']);
            foreach ($rows as $item) {
                fputcsv($out, [
                    $item->reference_number,
                    $item->employee->nip,
                    $item->employee->name,
                    $item->originWorkUnit?->name ?? $item->employee->workUnit?->name,
                    $item->proposalType->name,
                    $item->subject,
                    $item->status->label(),
                    $item->handler?->name,
                    optional($item->submitted_at)->format('d-m-Y H:i'),
                    optional($item->completed_at)->format('d-m-Y H:i'),
                    $item->result_summary,
                ]);
            }
            fclose($out);
        }, 'laporan-usulan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request): Builder
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(ProposalStatus::class)],
            'proposal_type_id' => ['nullable', 'integer', 'exists:proposal_types,id'],
            'work_unit_id' => ['nullable', 'integer', 'exists:work_units,id'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'official_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::PejabatBerwenang->value)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return Proposal::query()->with(['employee.workUnit', 'originWorkUnit', 'proposalType', 'handler'])
            ->when($validated['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($validated['proposal_type_id'] ?? null, fn ($q, $v) => $q->where('proposal_type_id', $v))
            ->when($validated['work_unit_id'] ?? null, fn ($q, $v) => $q->where('origin_work_unit_id', $v))
            ->when($validated['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))
            ->when($validated['official_id'] ?? null, fn ($q, $v) => $q->whereHas('approvals', fn ($a) => $a->where('decided_by', $v)))
            ->when($validated['from'] ?? null, fn ($q, $v) => $q->whereDate('submitted_at', '>=', $v))
            ->when($validated['to'] ?? null, fn ($q, $v) => $q->whereDate('submitted_at', '<=', $v))
            ->latest();
    }
}

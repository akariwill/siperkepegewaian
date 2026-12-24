<?php

namespace App\Http\Controllers\Master;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuthorityAssignment;
use App\Models\ProposalType;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthorityAssignmentController extends Controller
{
    public function __construct(private AuditService $audit) {}
    public function index(): View { return view('authorities.index', ['assignments' => AuthorityAssignment::query()->with(['user', 'proposalType'])->latest()->paginate(20)]); }
    public function create(): View { return $this->form(new AuthorityAssignment()); }
    public function store(Request $request): RedirectResponse { $item = AuthorityAssignment::query()->create($this->data($request)); $this->audit->record('master.authority.created', $item); return redirect()->route('master.authorities.index')->with('status', 'Kewenangan ditambahkan.'); }
    public function edit(AuthorityAssignment $authority): View { return $this->form($authority); }
    public function update(Request $request, AuthorityAssignment $authority): RedirectResponse { $old = $authority->toArray(); $authority->update($this->data($request)); $this->audit->record('master.authority.updated', $authority, $old, $authority->fresh()->toArray()); return redirect()->route('master.authorities.index')->with('status', 'Kewenangan diperbarui.'); }
    private function form(AuthorityAssignment $assignment): View { return view('authorities.form', ['assignment' => $assignment, 'officials' => User::query()->where('role', UserRole::PejabatBerwenang)->where('is_active', true)->orderBy('name')->get(), 'types' => ProposalType::query()->where('is_active', true)->orderBy('name')->get()]); }
    private function data(Request $request): array { return $request->validate(['user_id' => ['required', Rule::exists('users', 'id')->where('role', UserRole::PejabatBerwenang->value)->where('is_active', true)], 'proposal_type_id' => ['nullable', 'exists:proposal_types,id'], 'capacity' => ['required', 'string', 'max:255'], 'legal_basis' => ['nullable', 'string', 'max:255'], 'starts_at' => ['required', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'is_active' => ['required', 'boolean']]); }
}

<?php

namespace App\Http\Controllers\System;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveUserRequest;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $users = User::query()->with('employee')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.trim((string) $request->input('search')).'%';
                $q->where(fn ($x) => $x->where('name','like',$term)->orWhere('email','like',$term)->orWhereHas('employee',fn ($e) => $e->where('nip','like',$term)));
            })
            ->when(in_array($request->input('role'),array_column(UserRole::cases(),'value'),true),fn ($q) => $q->where('role',$request->input('role')))
            ->when(in_array($request->input('active'),['0','1'],true),fn ($q) => $q->where('is_active',$request->boolean('active')))
            ->orderBy('name')->paginate(20)->withQueryString();
        return view('users.index', ['users'=>$users,'roles'=>UserRole::cases(),
            'totalAccounts'=>User::count(),'activeAccounts'=>User::where('is_active',true)->count(),
            'pendingAccounts'=>User::where('is_active',false)->where('email','like','%@siper.invalid')->count()]);
    }

    public function create(): View { return $this->form(new User()); }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $data = $this->withEmployeeIdentity($request->validated());
        $user = User::query()->create($data);
        $this->audit->record('user.created', $user);
        return redirect()->route('system.users.index')->with('status', 'Akun pengguna ditambahkan.');
    }

    public function edit(User $user): View { return $this->form($user); }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $data = $this->withEmployeeIdentity($request->validated());
        if (blank($data['password'] ?? null)) unset($data['password']);
        abort_if(
            $user->is($request->user()) && (! (bool) $data['is_active'] || $data['role'] !== UserRole::SystemAdmin->value),
            422,
            'Administrator tidak dapat menonaktifkan atau mengubah role akunnya sendiri.'
        );
        $old = $user->only(['employee_id', 'name', 'email', 'role', 'is_active']);
        $user->update($data);
        $this->audit->record('user.updated', $user, $old, $user->only(['employee_id', 'name', 'email', 'role', 'is_active']));
        return redirect()->route('system.users.index')->with('status', 'Akun pengguna diperbarui.');
    }

    private function form(User $user): View
    {
        $employeeId = old('employee_id', $user->employee_id);

        return view('users.form', [
            'account' => $user,
            'roles' => UserRole::cases(),
            'selectedEmployee' => $employeeId ? Employee::query()->with(['position', 'workUnit'])->find($employeeId) : null,
        ]);
    }

    /** @param array<string,mixed> $data */
    private function withEmployeeIdentity(array $data): array
    {
        if (! empty($data['employee_id'])) {
            $employee = Employee::query()->where('is_active', true)->findOrFail($data['employee_id']);
            $data['name'] = $employee->name;
        }

        return $data;
    }
}

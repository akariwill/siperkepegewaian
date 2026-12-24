<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['employee_id', 'name', 'email', 'password', 'role', 'is_active'])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $currentRole = $this->getRawOriginal('role');

        return in_array(
            $currentRole,
            array_map(
                static fn (UserRole|string $role): string => $role instanceof UserRole
                    ? $role->value
                    : $role,
                $roles,
            ),
            true,
        );
    }

    public function roleEnum(): ?UserRole
    {
        return UserRole::tryFrom((string) $this->getRawOriginal('role'));
    }

    public function roleLabel(): string
    {
        return $this->roleEnum()?->label() ?? 'Role tidak dikenal';
    }

    public function dashboardRouteName(): ?string
    {
        return $this->roleEnum()?->dashboardRouteName();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function authorityAssignments(): HasMany
    {
        return $this->hasMany(AuthorityAssignment::class);
    }

    public function hasCurrentAuthority(?int $proposalTypeId = null): bool
    {
        return $this->authorityAssignments()
            ->where('is_active', true)
            ->whereDate('starts_at', '<=', today())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))
            ->when($proposalTypeId, fn ($query) => $query->where(
                fn ($inner) => $inner->whereNull('proposal_type_id')->orWhere('proposal_type_id', $proposalTypeId)
            ))
            ->exists();
    }
}

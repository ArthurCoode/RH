<?php

namespace App\Models;

use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Membership;
use App\Domain\Companies\Tenancy\CurrentCompany;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property list<string>|null $dismissed_tutorials
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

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
            'dismissed_tutorials' => 'array',
        ];
    }

    public function hasDismissedTutorial(string $name): bool
    {
        return in_array($name, $this->dismissed_tutorials ?? [], true);
    }

    public function dismissTutorial(string $name): void
    {
        $this->forceFill(['dismissed_tutorials' => array_values(array_unique([...$this->dismissed_tutorials ?? [], $name]))])->save();
    }

    public function reopenTutorial(string $name): void
    {
        $this->forceFill(['dismissed_tutorials' => array_values(array_diff($this->dismissed_tutorials ?? [], [$name]))])->save();
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return BelongsToMany<Company, $this>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'memberships')->withPivot('role')->withTimestamps();
    }

    /**
     * Papel do usuário na empresa; null quando não há vínculo.
     */
    public function roleIn(int $companyId): ?MembershipRole
    {
        return $this->memberships()->where('company_id', $companyId)->first()?->role;
    }

    public function roleInCurrentCompany(): ?MembershipRole
    {
        $current = app(CurrentCompany::class);

        return $current->has() ? $this->roleIn($current->id()) : null;
    }
}

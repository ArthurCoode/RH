<?php

namespace Database\Factories;

use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Membership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    protected $model = Membership::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => Company::factory(),
            'role' => MembershipRole::Owner,
        ];
    }

    public function role(MembershipRole $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }
}

<?php

use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Companies\Tenancy\WithCompanyContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;

final class CountUnitsJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public int $companyId) {}

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithCompanyContext($this->companyId)];
    }

    public function handle(): void
    {
        Cache::put("units-of-{$this->companyId}", Unit::query()->pluck('name')->all());
    }
}

it('reactivates the company inside a queued job', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    Unit::factory()->for($companyA)->create(['name' => 'Loja A']);
    Unit::factory()->for($companyB)->create(['name' => 'Loja B']);

    CountUnitsJob::dispatch($companyB->id);

    expect(Cache::get("units-of-{$companyB->id}"))->toBe(['Loja B'])
        ->and(app(CurrentCompany::class)->has())->toBeFalse();
});

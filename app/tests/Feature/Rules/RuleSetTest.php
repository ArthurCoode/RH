<?php

use App\Domain\Companies\Models\Company;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Rules\PublishDefaultRuleSet;
use App\Models\User;
use Illuminate\Support\Carbon;

it('falls back to config/jornada.php while nothing is published', function () {
    $ruleSet = app(CurrentRuleSet::class)->for(null);

    expect($ruleSet->exists)->toBeFalse()
        ->and($ruleSet->currentStage())->toBe(LawStage::FortyTwoHours)
        ->and($ruleSet->parameters()->weeklyMaxMinutes)->toBe(2520);
});

it('publishes the default only when the config changes', function () {
    $publish = app(PublishDefaultRuleSet::class);

    expect($publish->handle()['created'])->toBeTrue()
        ->and($publish->handle()['created'])->toBeFalse();

    config(['jornada.current_stage' => '40h']);
    $second = $publish->handle();

    expect($second['created'])->toBeTrue()
        ->and($second['rule_set']->version)->toBe(2)
        ->and(app(CurrentRuleSet::class)->for(null)->parameters()->weeklyMaxMinutes)->toBe(2400);
});

it('never edits a published version', function () {
    $ruleSet = app(PublishDefaultRuleSet::class)->handle()['rule_set'];

    $ruleSet->update(['source' => 'outra']);
})->throws(LogicException::class);

it('prefers the company own version and respects the start date', function () {
    $company = Company::factory()->create();
    app(PublishDefaultRuleSet::class)->handle();

    $own = RuleSet::query()->create([
        'company_id' => $company->id,
        'version' => 1,
        'valid_from' => '2027-01-01',
        'rules' => ['current_stage' => '40h'] + config('jornada'),
        'source' => 'Convenção coletiva X',
    ]);

    expect(app(CurrentRuleSet::class)->for($company->id, Carbon::parse('2026-12-31'))->company_id)->toBeNull()
        ->and(app(CurrentRuleSet::class)->for($company->id, Carbon::parse('2027-01-02'))->is($own))->toBeTrue()
        ->and(app(CurrentRuleSet::class)->for(Company::factory()->create()->id, Carbon::parse('2027-01-02'))->company_id)->toBeNull();
});

it('shows the rules in use, read only, with the provisional warning', function () {
    app(PublishDefaultRuleSet::class)->handle();
    $user = User::factory()->memberOf()->create();

    $this->actingAs($user)->get(route('rules.show'))
        ->assertOk()
        ->assertSee('Regras de jornada')
        ->assertSee('Padrão provisório')
        ->assertSee('42 h')
        ->assertSee('8 h 24 min')
        ->assertSee('versão 1')
        ->assertDontSee('wire:model', false);
});

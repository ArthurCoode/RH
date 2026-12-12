<?php

use App\Domain\Diagnostics\Models\DiagnosticLead;
use App\Livewire\Diagnostic\Calculator;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * Semana simples: segunda a sexta, 08h–16h com 2 pessoas (960 pessoa-min/dia).
 * 40h: ceil(960/480) = 2 pessoas/dia → Σ 10 → 2 funcionários.
 */
function simpleWeek(): array
{
    $week = [];

    foreach (range(1, 7) as $day) {
        $week[$day] = ['open' => $day <= 5, 'bands' => [['start' => '08:00', 'end' => '16:00', 'people' => '2']]];
    }

    return $week;
}

it('renders the public page without login, with SEO metadata', function () {
    $this->get(route('diagnostic'))
        ->assertOk()
        ->assertSee('Quantos funcionários você precisa na escala 5x2?')
        ->assertSee('<title>'.e(Calculator::PAGE_TITLE).'</title>', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('diagnostic').'"', false)
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('Não é orientação jurídica');
});

it('shows a diagnosis for the default form', function () {
    Livewire::test(Calculator::class)
        ->assertSee('Seu diagnóstico')
        ->assertDontSee('Falta um detalhe');
});

it('recalculates live as the form changes', function () {
    Livewire::test(Calculator::class)
        ->set('stage', '40h')
        ->set('mode', Calculator::MODE_DETAILED)
        ->set('week', simpleWeek())
        ->set('employees', '1')
        ->assertSee('Faltam pelo menos')
        ->assertSeeHtml('wire:key="hires-1-2"')
        ->set('employees', '2')
        ->assertSee('Sua equipe cobre a 5x2');
});

it('explains invalid input instead of failing', function () {
    $week = simpleWeek();
    $week[1]['bands'][0]['end'] = '07:00';

    Livewire::test(Calculator::class)
        ->set('mode', Calculator::MODE_DETAILED)
        ->set('week', $week)
        ->assertSee('Falta um detalhe')
        ->assertSee('o início precisa ser antes do fim');
});

it('survives tampered payloads from the browser', function () {
    Livewire::test(Calculator::class)
        ->set('mode', Calculator::MODE_DETAILED)
        ->set('week', [1 => ['open' => true, 'bands' => 'lixo'], 'x' => ['open' => true], 3 => 'texto'])
        ->assertSee('Informe pelo menos uma faixa de cobertura.')
        ->set('salary', '<script>')
        ->set('employees', 'muitos')
        ->assertDontSee('<script>', false);
});

it('starts in quick mode with four questions and a shortfall', function () {
    // Seg–Sáb, 08h–18h, 3 pessoas: ceil(1800/504) = 4 por dia → Σ 24 → 5 funcionários; tem 4.
    Livewire::test(Calculator::class)
        ->assertSet('mode', Calculator::MODE_SIMPLE)
        ->assertSee('Em quais dias você abre?')
        ->assertDontSee('Adicionar faixa')
        ->assertSeeHtml('wire:key="hires-1-5"')
        ->assertDontSee('Inviável');
});

it('recalculates quick mode as days, hours and people change', function () {
    // Seg–Sex, 08h–16h, 2 pessoas na etapa de 40h: 2 funcionários.
    Livewire::test(Calculator::class)
        ->set('stage', '40h')
        ->call('toggleOpenDay', 6)
        ->set('closesAt', '16:00')
        ->set('peopleAtOnce', '2')
        ->set('employees', '2')
        ->assertSee('Sua equipe cobre a 5x2')
        ->call('toggleOpenDay', 7)
        ->set('employees', '1')
        ->assertSee('Faltam pelo menos');
});

it('explains quick mode mistakes', function () {
    Livewire::test(Calculator::class)
        ->set('closesAt', '07:00')
        ->assertSee('O horário de fechamento precisa ser depois da abertura.')
        ->set('closesAt', '19:00')
        ->set('openDays', [])
        ->assertSee('Marque pelo menos um dia em que o negócio abre.')
        ->set('openDays', ['x', 99, '3', 3])
        ->assertSet('openDays', [3])
        ->set('mode', 'qualquer-coisa')
        ->assertSet('mode', Calculator::MODE_SIMPLE);
});

it('opens the detailed grid prefilled from quick mode', function () {
    $component = Livewire::test(Calculator::class)
        ->set('opensAt', '07:00')
        ->set('peopleAtOnce', '4')
        ->call('useDetailedMode')
        ->assertSet('mode', Calculator::MODE_DETAILED)
        ->assertSee('Adicionar faixa');

    $week = $component->get('week');

    expect($week[1]['bands'])->toBe([['start' => '07:00', 'end' => '18:00', 'people' => '4']])
        ->and($week[6]['open'])->toBeTrue()
        ->and($week[7]['open'])->toBeFalse();

    $component->call('useSimpleMode')->assertSee('Em quais dias você abre?');
});

it('caps the number of bands per day', function () {
    $component = Livewire::test(Calculator::class);

    foreach (range(1, 10) as $_) {
        $component->call('addBand', 1);
    }

    expect($component->get('week')[1]['bands'])->toHaveCount(Calculator::MAX_BANDS_PER_DAY);
});

it('saves a lead with consent and a snapshot without personal data', function () {
    Livewire::test(Calculator::class)
        ->set('mode', Calculator::MODE_DETAILED)
        ->set('week', simpleWeek())
        ->set('stage', '40h')
        ->set('employees', '1')
        ->set('email', '  Dono@Padaria.com.br ')
        ->set('consent', true)
        ->call('saveLead')
        ->assertHasNoErrors()
        ->assertSet('leadSent', true)
        ->assertSee('Diagnóstico guardado');

    $lead = DiagnosticLead::query()->sole();

    expect($lead->email)->toBe('dono@padaria.com.br')
        ->and($lead->consent_version)->toBe(DiagnosticLead::CONSENT_VERSION)
        ->and($lead->consent_text)->toBe(DiagnosticLead::CONSENT_TEXT)
        ->and($lead->diagnostic['stage'])->toBe('40h')
        ->and($lead->diagnostic['mode'])->toBe(Calculator::MODE_DETAILED)
        ->and($lead->diagnostic['result']['hires_needed'])->toBe(1)
        ->and($lead->diagnostic['bands'])->toHaveCount(5)
        ->and(array_keys($lead->diagnostic))->not->toContain('name', 'employees_names');
});

it('requires a valid email and explicit consent', function () {
    Livewire::test(Calculator::class)
        ->set('email', 'nao-e-email')
        ->call('saveLead')
        ->assertHasErrors(['email', 'consent']);

    expect(DiagnosticLead::query()->count())->toBe(0);
});

it('silently drops submissions that fill the honeypot', function () {
    Livewire::test(Calculator::class)
        ->set('email', 'robo@spam.com')
        ->set('consent', true)
        ->set('website', 'http://spam.example')
        ->call('saveLead')
        ->assertSet('leadSent', true);

    expect(DiagnosticLead::query()->count())->toBe(0);
});

it('rate limits lead submissions per IP', function () {
    RateLimiter::clear('diagnostic-lead:127.0.0.1');

    foreach (range(1, Calculator::LEADS_PER_HOUR_PER_IP) as $i) {
        Livewire::test(Calculator::class)
            ->set('email', "dono{$i}@padaria.com.br")
            ->set('consent', true)
            ->call('saveLead')
            ->assertHasNoErrors();
    }

    Livewire::test(Calculator::class)
        ->set('email', 'mais-um@padaria.com.br')
        ->set('consent', true)
        ->call('saveLead')
        ->assertHasErrors('email');

    expect(DiagnosticLead::query()->count())->toBe(Calculator::LEADS_PER_HOUR_PER_IP);
});

it('does not let the client reset the sent flag', function () {
    Livewire::test(Calculator::class)
        ->set('leadSent', true);
})->throws(CannotUpdateLockedPropertyException::class);

it('publishes a sitemap with the diagnostic page', function () {
    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee('<loc>'.route('diagnostic').'</loc>', false);
});

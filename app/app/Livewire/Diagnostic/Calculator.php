<?php

namespace App\Livewire\Diagnostic;

use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\DiagnosticCalculator;
use App\Domain\Diagnostics\DiagnosticInput;
use App\Domain\Diagnostics\DiagnosticParameters;
use App\Domain\Diagnostics\DiagnosticResult;
use App\Domain\Diagnostics\InvalidDiagnosticInput;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Diagnostics\Models\DiagnosticLead;
use App\Domain\Diagnostics\Weekday;
use App\Livewire\Concerns\EditsWeeklyCoverage;
use App\Support\BrazilianFormat;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Calculadora do diagnóstico 5x2, embutida na landing page (LandingPageController).
 * Sem login, sem banco, exceto o lead opcional.
 *
 * Tudo que chega do navegador é tratado como não confiável: os arrays são
 * relidos campo a campo em buildInput() e validados pelo domínio.
 */
class Calculator extends Component
{
    use EditsWeeklyCoverage;

    public const int LEADS_PER_HOUR_PER_IP = 5;

    public string $stage = '42h';

    public string $employees = '4';

    public string $salary = '2.000,00';

    public string $chargesPercent = '';

    public string $email = '';

    public bool $consent = false;

    /** Campo armadilha: invisível para pessoas, preenchido por robôs. */
    public string $website = '';

    #[Locked]
    public bool $leadSent = false;

    public function mount(): void
    {
        $this->chargesPercent = (string) config('jornada.diagnostic.default_charges_percent');

        $this->week = $this->defaultWeek();
    }

    /**
     * @return array{result: DiagnosticResult|null, error: string|null}
     */
    #[Computed]
    public function diagnosis(): array
    {
        try {
            return ['result' => (new DiagnosticCalculator)->calculate($this->buildInput()), 'error' => null];
        } catch (InvalidDiagnosticInput $e) {
            return ['result' => null, 'error' => $e->getMessage()];
        }
    }

    public function saveLead(): void
    {
        if ($this->leadSent) {
            return;
        }

        $this->email = trim($this->email);

        $this->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'consent' => ['accepted'],
        ], [
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Este e-mail não parece válido.',
            'consent.accepted' => 'Marque a autorização para podermos guardar seu e-mail.',
        ]);

        // Robô preencheu o campo invisível: finge sucesso e não grava nada.
        if ($this->website !== '') {
            $this->leadSent = true;

            return;
        }

        $rateKey = 'diagnostic-lead:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, self::LEADS_PER_HOUR_PER_IP)) {
            $this->addError('email', 'Muitos envios seguidos. Tente de novo mais tarde.');

            return;
        }

        $result = $this->diagnosis()['result'];

        if ($result === null) {
            $this->addError('email', 'Corrija o diagnóstico antes de enviar.');

            return;
        }

        RateLimiter::hit($rateKey, 3600);

        DiagnosticLead::query()->create([
            'email' => mb_strtolower($this->email),
            'consented_at' => now(),
            'consent_version' => DiagnosticLead::CONSENT_VERSION,
            'consent_text' => DiagnosticLead::CONSENT_TEXT,
            'diagnostic' => $this->snapshot($this->buildInput(), $result),
        ]);

        $this->leadSent = true;
        $this->reset('email', 'consent');
    }

    public function render(): View
    {
        $this->normalizeCoverageState();

        $employees = filter_var($this->employees, FILTER_VALIDATE_INT);

        return view('livewire.diagnostic.calculator', [
            'weekdays' => Weekday::cases(),
            'stages' => LawStage::cases(),
            'peopleHelp' => $this->peopleAtOnceHelp(
                DiagnosticParameters::forStage(LawStage::tryFrom($this->stage) ?? LawStage::FortyTwoHours),
                $employees === false ? null : $employees,
            ),
        ]);
    }

    private function buildInput(): DiagnosticInput
    {
        $bands = $this->coverageBands();

        $employees = filter_var($this->employees, FILTER_VALIDATE_INT);
        $charges = filter_var($this->chargesPercent, FILTER_VALIDATE_INT);
        $salaryCents = BrazilianFormat::parseMoneyToCents($this->salary);

        if ($employees === false) {
            throw new InvalidDiagnosticInput('Informe quantos funcionários você tem hoje.');
        }

        if ($salaryCents === null) {
            throw new InvalidDiagnosticInput('Informe o salário médio, por exemplo 2.000,00.');
        }

        if ($charges === false) {
            throw new InvalidDiagnosticInput('Informe o percentual de encargos.');
        }

        return new DiagnosticInput(
            bands: $bands,
            currentEmployees: $employees,
            averageSalaryCents: $salaryCents,
            stage: LawStage::tryFrom($this->stage) ?? LawStage::FortyTwoHours,
            chargesPercent: $charges,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(DiagnosticInput $input, DiagnosticResult $result): array
    {
        return [
            'stage' => $input->stage->value,
            'mode' => $this->isDetailed() ? self::MODE_DETAILED : self::MODE_SIMPLE,
            'current_employees' => $input->currentEmployees,
            'average_salary_cents' => $input->averageSalaryCents,
            'charges_percent' => $input->chargesPercent,
            'bands' => array_map(fn (CoverageBand $band) => [
                'weekday' => $band->weekday->value,
                'start_minute' => $band->startMinute,
                'end_minute' => $band->endMinute,
                'min_people' => $band->minPeople,
            ], $input->bands),
            'result' => $result->toArray(),
            'rules_source' => config('jornada.source'),
        ];
    }
}

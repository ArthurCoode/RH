<?php

namespace App\Livewire\Diagnostic;

use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\DiagnosticCalculator;
use App\Domain\Diagnostics\DiagnosticInput;
use App\Domain\Diagnostics\DiagnosticResult;
use App\Domain\Diagnostics\InvalidDiagnosticInput;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Diagnostics\Models\DiagnosticLead;
use App\Domain\Diagnostics\Weekday;
use App\Support\BrazilianFormat;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Diagnóstico 5x2 público (Fase 1). Sem login, sem banco, exceto o lead opcional.
 *
 * Tudo que chega do navegador é tratado como não confiável: os arrays são
 * relidos campo a campo em buildInput() e validados pelo domínio.
 */
class Calculator extends Component
{
    public const int MAX_BANDS_PER_DAY = 6;

    public const int LEADS_PER_HOUR_PER_IP = 5;

    public const string PAGE_TITLE = 'Calculadora da escala 5x2: quantos funcionários você precisa | RH na Mão';

    public const string PAGE_DESCRIPTION = 'Informe seu horário de funcionamento e sua equipe e veja, em 2 minutos, quantas pessoas faltam na escala 5x2 e quanto custa contratar, pagar hora extra ou mudar o horário. Grátis e sem cadastro.';

    /**
     * Perguntas frequentes: aparecem na página e nos dados estruturados (FAQPage).
     *
     * @var list<array{q: string, a: string}>
     */
    public const array FAQ = [
        [
            'q' => 'O que muda com a escala 5x2?',
            'a' => 'A Emenda Constitucional 141/2026 encerra a escala 6x1: cada funcionário passa a ter duas folgas remuneradas por semana. A jornada semanal cai de 44 para 42 horas na vigência e depois para 40 horas, sem redução de salário. Convenções e acordos coletivos podem prever regimes diferentes.',
        ],
        [
            'q' => 'Como a calculadora chega ao número de funcionários?',
            'a' => 'Para cada dia, ela calcula quantas pessoas precisam trabalhar para cobrir as faixas que você informou sem passar da jornada diária. Depois, como cada pessoa trabalha no máximo 5 dias por semana, divide o total por 5. Também considera que ninguém trabalha duas vezes no mesmo dia. O resultado é um mínimo: a escala real pode precisar de um pouco mais por causa do encaixe dos turnos.',
        ],
        [
            'q' => 'O resultado vale como orientação jurídica?',
            'a' => 'Não. É uma estimativa para planejamento. Confirme as regras e os custos com seu contador e verifique a convenção coletiva da sua categoria.',
        ],
        [
            'q' => 'Os dados que eu digito ficam guardados?',
            'a' => 'Só se você pedir para guardar o diagnóstico informando seu e-mail. Nesse caso guardamos o e-mail e os números do diagnóstico, sem nome de funcionário. Você pode pedir a exclusão quando quiser.',
        ],
    ];

    public const string MODE_SIMPLE = 'simple';

    public const string MODE_DETAILED = 'detailed';

    public string $stage = '42h';

    /** Modo rápido (padrão): um horário e um número de pessoas para todos os dias abertos. */
    public string $mode = self::MODE_SIMPLE;

    /** @var array<int|string, mixed> Dias abertos no modo rápido (ISO 1–7). */
    public array $openDays = [1, 2, 3, 4, 5, 6];

    public string $opensAt = '08:00';

    public string $closesAt = '18:00';

    public string $peopleAtOnce = '3';

    /**
     * Grade da semana, indexada pelo valor ISO do Weekday (1 = segunda).
     *
     * @var array<int|string, mixed>
     */
    public array $week = [];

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

        foreach (Weekday::cases() as $weekday) {
            $this->week[$weekday->value] = [
                'open' => $weekday !== Weekday::Sunday,
                'bands' => [
                    ['start' => '08:00', 'end' => '13:00', 'people' => '2'],
                    ['start' => '13:00', 'end' => '19:00', 'people' => '3'],
                ],
            ];
        }
    }

    /**
     * Abre o modo detalhado já preenchido com o que foi informado no modo rápido.
     */
    public function useDetailedMode(): void
    {
        $openDays = $this->normalizedOpenDays();

        foreach (Weekday::cases() as $weekday) {
            $this->week[$weekday->value] = [
                'open' => in_array($weekday->value, $openDays, true),
                'bands' => [['start' => $this->opensAt, 'end' => $this->closesAt, 'people' => $this->peopleAtOnce]],
            ];
        }

        $this->mode = self::MODE_DETAILED;
    }

    public function useSimpleMode(): void
    {
        $this->mode = self::MODE_SIMPLE;
    }

    public function toggleOpenDay(int $day): void
    {
        $days = $this->normalizedOpenDays();

        $this->openDays = in_array($day, $days, true)
            ? array_values(array_diff($days, [$day]))
            : $this->normalizeDays([...$days, $day]);
    }

    public function addBand(int $day): void
    {
        $bands = $this->bandsOf($day);

        if (count($bands) >= self::MAX_BANDS_PER_DAY) {
            return;
        }

        $last = end($bands);
        $start = is_array($last) && is_string($last['end'] ?? null) ? $last['end'] : '08:00';

        $this->week[$day]['bands'][] = ['start' => $start, 'end' => $start, 'people' => '1'];
    }

    public function removeBand(int $day, int $index): void
    {
        $bands = $this->bandsOf($day);
        unset($bands[$index]);
        $this->week[$day]['bands'] = array_values($bands);
    }

    public function copyMondayToOpenDays(): void
    {
        $monday = $this->bandsOf(Weekday::Monday->value);

        foreach (Weekday::cases() as $weekday) {
            if ($weekday !== Weekday::Monday && ($this->week[$weekday->value]['open'] ?? false)) {
                $this->week[$weekday->value]['bands'] = $monday;
            }
        }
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
        $this->normalizeWeek();
        $this->openDays = $this->normalizedOpenDays();

        if (! $this->isDetailed()) {
            $this->mode = self::MODE_SIMPLE;
        }

        return view('livewire.diagnostic.calculator', [
            'weekdays' => Weekday::cases(),
            'stages' => LawStage::cases(),
            'faq' => self::FAQ,
        ])->layout('layouts.public', [
            'title' => self::PAGE_TITLE,
            'description' => self::PAGE_DESCRIPTION,
            'canonical' => route('diagnostic'),
            'jsonLd' => $this->faqJsonLd(),
        ]);
    }

    private function faqJsonLd(): string
    {
        return (string) json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ], self::FAQ),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /**
     * Reescreve a grade no formato esperado, descartando o que não for reconhecido.
     * Idempotente: pode rodar a cada requisição.
     *
     * @return array<int, array{open: bool, bands: list<array{start: string, end: string, people: string}>}>
     */
    private function normalizeWeek(): array
    {
        $clean = [];

        foreach (Weekday::cases() as $weekday) {
            $day = $this->week[$weekday->value] ?? [];
            $day = is_array($day) ? $day : [];
            $bands = is_array($day['bands'] ?? null) ? array_values($day['bands']) : [];

            $clean[$weekday->value] = [
                'open' => filter_var($day['open'] ?? false, FILTER_VALIDATE_BOOL),
                'bands' => array_map(fn (mixed $band) => [
                    'start' => $this->scalarString($band, 'start'),
                    'end' => $this->scalarString($band, 'end'),
                    'people' => $this->scalarString($band, 'people'),
                ], array_slice($bands, 0, self::MAX_BANDS_PER_DAY)),
            ];
        }

        $this->week = $clean;

        return $clean;
    }

    private function scalarString(mixed $band, string $key): string
    {
        $value = is_array($band) ? ($band[$key] ?? '') : '';

        return is_scalar($value) ? (string) $value : '';
    }

    private function isDetailed(): bool
    {
        return $this->mode === self::MODE_DETAILED;
    }

    /**
     * @return list<int>
     */
    private function normalizedOpenDays(): array
    {
        return $this->normalizeDays($this->openDays);
    }

    /**
     * Mantém só dias ISO válidos, sem repetição e em ordem.
     *
     * @param  array<int|string, mixed>  $days
     * @return list<int>
     */
    private function normalizeDays(array $days): array
    {
        $valid = [];

        foreach ($days as $day) {
            $day = is_scalar($day) ? filter_var($day, FILTER_VALIDATE_INT) : false;

            if ($day !== false && Weekday::tryFrom($day) !== null) {
                $valid[$day] = $day;
            }
        }

        ksort($valid);

        return array_values($valid);
    }

    /**
     * Modo rápido: uma faixa igual em cada dia aberto.
     *
     * @return list<CoverageBand>
     */
    private function simpleBands(): array
    {
        $days = $this->normalizedOpenDays();

        if ($days === []) {
            throw new InvalidDiagnosticInput('Marque pelo menos um dia em que o negócio abre.');
        }

        $start = BrazilianFormat::parseTimeToMinutes($this->opensAt);
        $end = BrazilianFormat::parseTimeToMinutes($this->closesAt);
        $people = filter_var($this->peopleAtOnce, FILTER_VALIDATE_INT);

        if ($start === null || $end === null) {
            throw new InvalidDiagnosticInput('Confira o horário de abertura e de fechamento.');
        }

        if ($start >= $end) {
            throw new InvalidDiagnosticInput('O horário de fechamento precisa ser depois da abertura.');
        }

        if ($people === false || $people < 1) {
            throw new InvalidDiagnosticInput('Informe quantas pessoas precisam trabalhar ao mesmo tempo.');
        }

        return array_map(
            fn (int $day) => new CoverageBand(Weekday::from($day), $start, $end, $people),
            $days,
        );
    }

    /**
     * Modo detalhado: as faixas de cada dia aberto da grade.
     *
     * @return list<CoverageBand>
     */
    private function detailedBands(): array
    {
        $week = $this->normalizeWeek();
        $bands = [];

        foreach (Weekday::cases() as $weekday) {
            if (! $week[$weekday->value]['open']) {
                continue;
            }

            foreach ($week[$weekday->value]['bands'] as $band) {
                $start = BrazilianFormat::parseTimeToMinutes($band['start']);
                $end = BrazilianFormat::parseTimeToMinutes($band['end']);
                $people = filter_var($band['people'], FILTER_VALIDATE_INT);

                if ($start === null || $end === null) {
                    throw new InvalidDiagnosticInput("Confira os horários de {$weekday->label()}.");
                }

                if ($people === false) {
                    throw new InvalidDiagnosticInput("Informe quantas pessoas cada faixa de {$weekday->label()} precisa.");
                }

                $bands[] = new CoverageBand($weekday, $start, $end, $people);
            }
        }

        return $bands;
    }

    private function buildInput(): DiagnosticInput
    {
        $bands = $this->isDetailed() ? $this->detailedBands() : $this->simpleBands();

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
     * @return array<int, mixed>
     */
    private function bandsOf(int $day): array
    {
        $bands = $this->week[$day]['bands'] ?? [];

        return is_array($bands) ? array_values($bands) : [];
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

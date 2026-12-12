<?php

namespace App\Livewire\Concerns;

use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\DiagnosticCalculator;
use App\Domain\Diagnostics\DiagnosticParameters;
use App\Domain\Diagnostics\InvalidDiagnosticInput;
use App\Domain\Diagnostics\Weekday;
use App\Support\BrazilianFormat;

/**
 * Editor de horário e cobertura da semana, compartilhado entre o Diagnóstico 5x2
 * (público) e a cobertura da unidade (área logada). A marcação fica em
 * resources/views/livewire/partials/coverage-editor.blade.php.
 *
 * Modo rápido: um horário e um número de pessoas para todos os dias abertos.
 * Modo detalhado: faixas por dia. Tudo que chega do navegador é relido campo a
 * campo antes de virar CoverageBand (validada pelo domínio).
 */
trait EditsWeeklyCoverage
{
    public const int MAX_BANDS_PER_DAY = 6;

    public const string MODE_SIMPLE = 'simple';

    public const string MODE_DETAILED = 'detailed';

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

    /**
     * Grade inicial do modo detalhado.
     *
     * @return array<int, array{open: bool, bands: list<array{start: string, end: string, people: string}>}>
     */
    protected function defaultWeek(): array
    {
        $week = [];

        foreach (Weekday::cases() as $weekday) {
            $week[$weekday->value] = [
                'open' => $weekday !== Weekday::Sunday,
                'bands' => [
                    ['start' => '08:00', 'end' => '13:00', 'people' => '2'],
                    ['start' => '13:00', 'end' => '19:00', 'people' => '3'],
                ],
            ];
        }

        return $week;
    }

    /**
     * Carrega faixas salvas: se todo dia aberto tem a mesma faixa única, usa o
     * modo rápido; senão, abre a grade detalhada.
     *
     * @param  list<CoverageBand>  $bands
     */
    protected function fillFromBands(array $bands): void
    {
        if ($bands === []) {
            return;
        }

        $byDay = [];

        foreach ($bands as $band) {
            $byDay[$band->weekday->value][] = $band;
        }

        $signatures = array_unique(array_map(
            fn (array $dayBands) => count($dayBands) === 1
                ? $dayBands[0]->startMinute.'-'.$dayBands[0]->endMinute.'-'.$dayBands[0]->minPeople
                : 'multi',
            $byDay,
        ));

        $this->week = [];

        foreach (Weekday::cases() as $weekday) {
            $dayBands = $byDay[$weekday->value] ?? [];

            $this->week[$weekday->value] = [
                'open' => $dayBands !== [],
                'bands' => $dayBands === []
                    ? [['start' => '08:00', 'end' => '18:00', 'people' => '1']]
                    : array_map(fn (CoverageBand $band) => [
                        'start' => BrazilianFormat::minutesToTime($band->startMinute),
                        'end' => BrazilianFormat::minutesToTime($band->endMinute),
                        'people' => (string) $band->minPeople,
                    ], $dayBands),
            ];
        }

        $this->openDays = array_map('intval', array_keys($byDay));

        if (count($signatures) === 1 && reset($signatures) !== 'multi') {
            $first = $bands[0];
            $this->opensAt = BrazilianFormat::minutesToTime($first->startMinute);
            $this->closesAt = BrazilianFormat::minutesToTime($first->endMinute);
            $this->peopleAtOnce = (string) $first->minPeople;
            $this->mode = self::MODE_SIMPLE;

            return;
        }

        $this->mode = self::MODE_DETAILED;
    }

    /**
     * Chame no render(): mantém o estado no formato esperado.
     */
    protected function normalizeCoverageState(): void
    {
        $this->normalizeWeek();
        $this->openDays = $this->normalizedOpenDays();

        if (! $this->isDetailed()) {
            $this->mode = self::MODE_SIMPLE;
        }
    }

    /**
     * @return list<CoverageBand>
     *
     * @throws InvalidDiagnosticInput
     */
    protected function coverageBands(): array
    {
        return $this->isDetailed() ? $this->detailedBands() : $this->simpleBands();
    }

    /**
     * Ajuda ao vivo da pergunta "quantas pessoas ao mesmo tempo", no modo rápido.
     *
     * - explanation: por que a equipe total é maior que o número digitado;
     * - warning: o número digitado é igual ou maior que a equipe (sinal de que a
     *   pessoa informou o total da equipe, e não quantas ficam juntas).
     *
     * @return array{explanation: string|null, warning: string|null}
     */
    protected function peopleAtOnceHelp(DiagnosticParameters $parameters, ?int $teamSize): array
    {
        $none = ['explanation' => null, 'warning' => null];

        if ($this->isDetailed()) {
            return $none;
        }

        try {
            $bands = $this->simpleBands();
            $required = (new DiagnosticCalculator)->requiredEmployees($bands, $parameters);
        } catch (InvalidDiagnosticInput) {
            return $none;
        }

        $atOnce = $bands[0]->minPeople;
        $days = count($bands);
        $restDays = 7 - $parameters->workDaysPerWeek;

        $explanation = 'Com '.$atOnce.' ao mesmo tempo, das '.BrazilianFormat::minutesToTime($bands[0]->startMinute)
            .' às '.BrazilianFormat::minutesToTime($bands[0]->endMinute).', '.$days.' '.($days === 1 ? 'dia' : 'dias').' por semana, '
            .'a equipe precisa de pelo menos '.$required.' '.($required === 1 ? 'pessoa' : 'pessoas')
            .': cada uma trabalha no máximo '.BrazilianFormat::duration($parameters->weeklyMaxMinutes).' por semana e folga '
            .$restDays.' '.($restDays === 1 ? 'dia' : 'dias').'.';

        $warning = $teamSize !== null && $teamSize > 0 && $atOnce > 1 && $atOnce >= $teamSize
            ? 'Esse número é de pessoas trabalhando juntas, não o total da equipe ('.$teamSize.'). Confira se é isso mesmo.'
            : null;

        return ['explanation' => $explanation, 'warning' => $warning];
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

    /**
     * @return array<int, mixed>
     */
    private function bandsOf(int $day): array
    {
        $bands = $this->week[$day]['bands'] ?? [];

        return is_array($bands) ? array_values($bands) : [];
    }
}

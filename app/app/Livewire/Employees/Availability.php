<?php

namespace App\Livewire\Employees;

use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Actions\AddAvailability;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\InvalidAvailability;
use App\Domain\Employees\Models\Availability as AvailabilityModel;
use App\Domain\Employees\Models\Employee;
use App\Support\BrazilianFormat;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Quando a pessoa NÃO pode trabalhar (estuda, outro emprego) e quando PREFERE.
 */
#[Title('Disponibilidade')]
class Availability extends Component
{
    public Employee $employee;

    public string $kind = 'unavailable';

    /** @var array<int|string, mixed> */
    public array $days = [];

    public bool $allDay = true;

    public string $startsAt = '08:00';

    public string $endsAt = '12:00';

    /**
     * $employee chega pelo route model binding, filtrado pela empresa ativa.
     */
    public function mount(Employee $employee): void
    {
        $this->authorize('update', $employee);
        $this->employee = $employee;
    }

    /**
     * Períodos agrupados pelo dia da semana (ISO).
     *
     * @return array<int, list<AvailabilityModel>>
     */
    #[Computed]
    public function byDay(): array
    {
        $byDay = [];

        foreach ($this->employee->availabilities()->get() as $item) {
            $byDay[$item->weekday->value][] = $item;
        }

        return $byDay;
    }

    public function toggleDay(int $day): void
    {
        $days = $this->selectedDays();
        $values = array_map(fn (Weekday $weekday) => $weekday->value, $days);

        $this->days = in_array($day, $values, true)
            ? array_values(array_diff($values, [$day]))
            : [...$values, $day];
    }

    public function add(AddAvailability $addAvailability): void
    {
        $this->authorize('update', $this->employee);
        $this->resetErrorBag();

        $kind = AvailabilityKind::tryFrom($this->kind) ?? AvailabilityKind::Unavailable;
        $start = $this->allDay ? 0 : BrazilianFormat::parseTimeToMinutes($this->startsAt);
        $end = $this->allDay ? 1440 : BrazilianFormat::parseTimeToMinutes($this->endsAt);

        if ($start === null || $end === null) {
            $this->addError('period', 'Confira os horários do período.');

            return;
        }

        try {
            $addAvailability->handle($this->employee, $kind, $this->selectedDays(), $start, $end);
        } catch (InvalidAvailability $e) {
            $this->addError('period', $e->getMessage());

            return;
        }

        $this->days = [];
        unset($this->byDay);

        Flux::toast(variant: 'success', text: 'Disponibilidade salva.');
    }

    public function remove(int $id): void
    {
        $this->authorize('update', $this->employee);

        $this->employee->availabilities()->whereKey($id)->delete();
        unset($this->byDay);
    }

    public function render(): View
    {
        return view('livewire.employees.availability', [
            'weekdays' => Weekday::cases(),
            'kinds' => AvailabilityKind::cases(),
            'selected' => array_map(fn (Weekday $weekday) => $weekday->value, $this->selectedDays()),
        ]);
    }

    /**
     * @return list<Weekday>
     */
    private function selectedDays(): array
    {
        $days = [];

        foreach ($this->days as $day) {
            $weekday = is_scalar($day) ? Weekday::tryFrom((int) $day) : null;

            if ($weekday !== null) {
                $days[$weekday->value] = $weekday;
            }
        }

        ksort($days);

        return array_values($days);
    }
}

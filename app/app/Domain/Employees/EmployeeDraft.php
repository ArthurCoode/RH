<?php

namespace App\Domain\Employees;

use App\Domain\Diagnostics\DiagnosticInput;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Support\BrazilianFormat;

/**
 * Funcionário validado, pronto para gravar. É a MESMA validação no cadastro
 * manual e em cada linha da planilha importada.
 *
 * Recebe o texto como a pessoa digitou ("42", "2.500,00", "11/03/2024") e
 * converte para os inteiros do domínio (minutos, centavos).
 */
final readonly class EmployeeDraft
{
    /**
     * @param  list<string>  $skills
     */
    public function __construct(
        public string $name,
        public ?string $roleTitle,
        public int $weeklyMinutes,
        public ?int $salaryCents,
        public ?string $hiredOn,
        public array $skills,
    ) {}

    /**
     * @param  list<string>  $skills
     *
     * @throws InvalidEmployeeData
     */
    public static function fromInput(
        string $name,
        string $roleTitle,
        string $weeklyHours,
        string $salary = '',
        string $hiredOn = '',
        array $skills = [],
    ): self {
        $errors = [];

        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        $roleTitle = trim((string) preg_replace('/\s+/u', ' ', $roleTitle));

        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Informe o nome (pelo menos 2 letras).';
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = 'O nome pode ter até 120 caracteres.';
        }

        if (mb_strlen($roleTitle) > 80) {
            $errors['role_title'] = 'O cargo pode ter até 80 caracteres.';
        }

        $weeklyMinutes = BrazilianFormat::parseHoursToMinutes($weeklyHours);
        $maxHours = intdiv(Employee::MAX_WEEKLY_MINUTES, 60);

        if (trim($weeklyHours) === '' || $weeklyMinutes === null) {
            $errors['weekly_hours'] = 'Informe as horas por semana, por exemplo 42 ou 36:30.';
        } elseif ($weeklyMinutes < Employee::MIN_WEEKLY_MINUTES || $weeklyMinutes > Employee::MAX_WEEKLY_MINUTES) {
            $errors['weekly_hours'] = "As horas por semana devem ficar entre 1 e {$maxHours}.";
        }

        $salaryCents = null;

        if (trim($salary) !== '') {
            $salaryCents = BrazilianFormat::parseMoneyToCents($salary);

            if ($salaryCents === null || $salaryCents <= 0 || $salaryCents > DiagnosticInput::MAX_SALARY_CENTS) {
                $errors['salary'] = 'Salário inválido. Use o formato 2.500,00 ou deixe em branco.';
            }
        }

        $hiredOnIso = null;

        if (trim($hiredOn) !== '') {
            $hiredOnIso = BrazilianFormat::parseDate($hiredOn);

            if ($hiredOnIso === null) {
                $errors['hired_on'] = 'Data de admissão inválida. Use dd/mm/aaaa.';
            } elseif ($hiredOnIso > now()->addYear()->toDateString()) {
                $errors['hired_on'] = 'A data de admissão está muito no futuro.';
            }
        }

        $cleanSkills = self::cleanSkills($skills);

        if (count($cleanSkills) > Skill::MAX_PER_EMPLOYEE) {
            $errors['skills'] = 'Cada pessoa pode ter até '.Skill::MAX_PER_EMPLOYEE.' competências.';
        } else {
            foreach ($cleanSkills as $skill) {
                if (mb_strlen($skill) > Skill::MAX_LENGTH) {
                    $errors['skills'] = 'Cada competência pode ter até '.Skill::MAX_LENGTH.' caracteres.';
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidEmployeeData($errors);
        }

        return new self(
            name: $name,
            roleTitle: $roleTitle === '' ? null : $roleTitle,
            weeklyMinutes: (int) $weeklyMinutes,
            salaryCents: $salaryCents,
            hiredOn: $hiredOnIso,
            skills: $cleanSkills,
        );
    }

    /**
     * Sem vazios e sem repetição (ignorando maiúsculas).
     *
     * @param  list<string>  $skills
     * @return list<string>
     */
    public static function cleanSkills(array $skills): array
    {
        $clean = [];

        foreach ($skills as $skill) {
            $skill = Skill::normalizeName($skill);

            if ($skill !== '') {
                $clean[mb_strtolower($skill)] = $skill;
            }
        }

        return array_values($clean);
    }
}

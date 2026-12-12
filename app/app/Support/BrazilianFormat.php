<?php

namespace App\Support;

/**
 * Conversões de borda entre o que a pessoa digita/lê e os inteiros do domínio (ADR 0004).
 */
final class BrazilianFormat
{
    /**
     * "2.500,50", "2500,5", "2500.50", "R$ 2.500" → centavos. Retorna null se não for um valor válido.
     */
    public static function parseMoneyToCents(string $value): ?int
    {
        $clean = preg_replace('/[^\d,.]/', '', $value) ?? '';

        if ($clean === '') {
            return null;
        }

        // Com vírgula, ela é o separador decimal e os pontos são de milhar.
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean) === 1) {
            // "2.500" sem vírgula: ponto como separador de milhar.
            $clean = str_replace('.', '', $clean);
        }

        if (preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', $clean, $matches) !== 1) {
            return null;
        }

        $cents = str_pad($matches[2] ?? '', 2, '0');

        return (int) $matches[1] * 100 + (int) $cents;
    }

    public static function money(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /**
     * Minutos → "6 h", "12 h 30 min", "45 min".
     */
    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => "{$rest} min",
            $rest === 0 => "{$hours} h",
            default => "{$hours} h {$rest} min",
        };
    }

    /**
     * "08:30" → 510. Retorna null se não for um horário válido (24:00 é aceito como fim do dia).
     */
    public static function parseTimeToMinutes(string $value): ?int
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $value, $m) === 1) {
            return (int) $m[1] * 60 + (int) $m[2];
        }

        return $value === '24:00' ? 1440 : null;
    }

    /**
     * 510 → "08:30"; 1440 → "24:00".
     */
    public static function minutesToTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Carga horária digitada → minutos: "42", "42h", "42 horas", "42:30", "36,5", "36.5".
     * Retorna null se não for reconhecida.
     */
    public static function parseHoursToMinutes(string $value): ?int
    {
        $clean = mb_strtolower(trim($value));
        $clean = trim((string) preg_replace('/\s*(h|hs|hrs|horas?)\s*$/u', '', $clean));

        if (preg_match('/^(\d{1,3})(?::([0-5]\d))?$/', $clean, $m) === 1) {
            return (int) $m[1] * 60 + (int) ($m[2] ?? 0);
        }

        if (preg_match('/^(\d{1,3})[,.](\d{1,2})$/', $clean, $m) === 1) {
            $fraction = (int) str_pad($m[2], 2, '0');

            return (int) $m[1] * 60 + intdiv($fraction * 60, 100);
        }

        return null;
    }

    /**
     * "11/03/2024", "2024-03-11" → "2024-03-11". Retorna null se a data não existir.
     */
    public static function parseDate(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m) === 1) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) === 1) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }
}

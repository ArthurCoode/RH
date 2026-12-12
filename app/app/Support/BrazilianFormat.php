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
}

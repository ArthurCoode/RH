<?php

namespace App\Domain\Scheduling\Solver;

/**
 * Assinatura HMAC-SHA256 dos pedidos entre o Laravel e o serviço de escalas.
 *
 * Assina "timestamp.corpo". Sem o segredo ninguém forja um pedido, e um pedido
 * capturado só vale por MAX_SKEW_SECONDS. Mesmo formato do Signature.java.
 */
final readonly class SolverSignature
{
    public const string TIMESTAMP_HEADER = 'X-Solver-Timestamp';

    public const string SIGNATURE_HEADER = 'X-Solver-Signature';

    public const int MAX_SKEW_SECONDS = 300;

    public const int MIN_SECRET_LENGTH = 32;

    public function __construct(private string $secret)
    {
        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw SolverUnavailable::notConfigured();
        }
    }

    public static function fromConfig(): self
    {
        $secret = config('services.solver.secret');

        return new self(is_string($secret) ? $secret : '');
    }

    public static function isConfigured(): bool
    {
        $secret = config('services.solver.secret');

        return is_string($secret) && strlen($secret) >= self::MIN_SECRET_LENGTH;
    }

    public function sign(int $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $this->secret);
    }

    /**
     * @return array<string, string>
     */
    public function headers(string $body, ?int $timestamp = null): array
    {
        $timestamp ??= now()->getTimestamp();

        return [
            self::TIMESTAMP_HEADER => (string) $timestamp,
            self::SIGNATURE_HEADER => $this->sign($timestamp, $body),
        ];
    }

    public function verify(?string $timestamp, ?string $signature, string $body): bool
    {
        if ($timestamp === null || $signature === null || ! ctype_digit(trim($timestamp))) {
            return false;
        }

        $time = (int) trim($timestamp);

        if (abs(now()->getTimestamp() - $time) > self::MAX_SKEW_SECONDS) {
            return false;
        }

        // hash_equals compara em tempo constante.
        return hash_equals($this->sign($time, $body), trim($signature));
    }
}

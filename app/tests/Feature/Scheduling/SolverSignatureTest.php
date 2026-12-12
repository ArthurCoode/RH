<?php

use App\Domain\Scheduling\Solver\SolverSignature;
use App\Domain\Scheduling\Solver\SolverUnavailable;
use Illuminate\Support\Carbon;

it('produces the same signature as the Java service for a known vector', function () {
    // Mesmo vetor de solver/src/test/java/.../SignatureTest.java.
    $signature = new SolverSignature('segredo-de-teste-com-mais-de-32-caracteres');

    expect($signature->sign(1_800_000_000, '{"a":1}'))
        ->toBe('81d67b83ad2f9ff109c2ce04fd7c06ab6d72a2b1432587b8985e8e4bb2ef14ee');
});

it('accepts a fresh signature and rejects tampering, another secret or an old timestamp', function () {
    Carbon::setTestNow('2026-12-12 10:00:00');
    $signature = new SolverSignature(str_repeat('a', 40));
    $now = now()->getTimestamp();
    $good = $signature->sign($now, '{"ok":true}');

    expect($signature->verify((string) $now, $good, '{"ok":true}'))->toBeTrue()
        ->and($signature->verify((string) $now, $good, '{"ok":false}'))->toBeFalse()
        ->and((new SolverSignature(str_repeat('b', 40)))->verify((string) $now, $good, '{"ok":true}'))->toBeFalse()
        ->and($signature->verify((string) ($now - 301), $signature->sign($now - 301, '{"ok":true}'), '{"ok":true}'))->toBeFalse()
        ->and($signature->verify(null, $good, '{"ok":true}'))->toBeFalse()
        ->and($signature->verify('abc', $good, '{"ok":true}'))->toBeFalse();
});

it('refuses a missing or short secret', function () {
    config(['services.solver.secret' => 'curto']);

    expect(SolverSignature::isConfigured())->toBeFalse()
        ->and(fn () => SolverSignature::fromConfig())->toThrow(SolverUnavailable::class);
});

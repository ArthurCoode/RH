<?php

use App\Support\IntMath;

it('rounds divisions up', function (int $a, int $b, int $expected) {
    expect(IntMath::ceilDiv($a, $b))->toBe($expected);
})->with([[7, 2, 4], [8, 2, 4], [0, 5, 0], [1, 480, 1]]);

it('rounds divisions half up', function (int $a, int $b, int $expected) {
    expect(IntMath::roundDiv($a, $b))->toBe($expected);
})->with([[5, 2, 3], [4, 3, 1], [5, 3, 2], [0, 7, 0]]);

it('rejects negative dividends and non-positive divisors', function (int $a, int $b) {
    IntMath::ceilDiv($a, $b);
})->with([[-1, 2], [1, 0], [1, -3]])->throws(InvalidArgumentException::class);

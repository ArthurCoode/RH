<?php

use App\Support\BrazilianFormat;

it('parses money typed in Brazilian and plain formats', function (string $typed, ?int $cents) {
    expect(BrazilianFormat::parseMoneyToCents($typed))->toBe($cents);
})->with([
    ['2.000,00', 200_000],
    ['2000,5', 200_050],
    ['2000.50', 200_050],
    ['2.500', 250_000],
    ['R$ 1.234.567,89', 123_456_789],
    ['1518', 151_800],
    ['', null],
    ['abc', null],
    ['1,234,5', null],
]);

it('formats money and durations', function () {
    expect(BrazilianFormat::money(101_400))->toBe('R$ 1.014,00')
        ->and(BrazilianFormat::money(123_456_789))->toBe('R$ 1.234.567,89')
        ->and(BrazilianFormat::duration(720))->toBe('12 h')
        ->and(BrazilianFormat::duration(750))->toBe('12 h 30 min')
        ->and(BrazilianFormat::duration(45))->toBe('45 min');
});

it('parses times', function (string $typed, ?int $minutes) {
    expect(BrazilianFormat::parseTimeToMinutes($typed))->toBe($minutes);
})->with([['08:30', 510], ['00:00', 0], ['23:59', 1439], ['24:00', 1440], ['24:30', null], ['8:30', null], ['', null]]);

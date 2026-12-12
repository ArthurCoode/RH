<?php

use App\Domain\Employees\Import\SheetParser;
use App\Domain\Employees\Import\SheetTooLarge;

it('reads rows pasted from a spreadsheet, using the header to find the columns', function () {
    $pasted = "Competências\tNome\tHoras por semana\tCargo\n"
        ."Caixa, Abertura\tMaria da Silva\t42\tAtendente\n"
        ."\n"
        ."Estoque\tJoão Souza\t36:30\tRepositor\n";

    $sheet = (new SheetParser)->parse($pasted);

    expect($sheet->hasHeader)->toBeTrue()
        ->and($sheet->rows)->toHaveCount(2)
        ->and($sheet->rows[0]->name)->toBe('Maria da Silva')
        ->and($sheet->rows[0]->roleTitle)->toBe('Atendente')
        ->and($sheet->rows[0]->weeklyHours)->toBe('42')
        ->and($sheet->rows[0]->skills)->toBe(['Caixa', 'Abertura'])
        ->and($sheet->rows[0]->line)->toBe(2)
        ->and($sheet->rows[1]->line)->toBe(4); // a linha em branco conta: é a linha da planilha
});

it('uses the template order when there is no header', function () {
    $sheet = (new SheetParser)->parse("Ana\tCaixa\t40\tCaixa / Fechamento\t2.200,00\t01/02/2024");

    expect($sheet->hasHeader)->toBeFalse()
        ->and($sheet->rows[0]->name)->toBe('Ana')
        ->and($sheet->rows[0]->skills)->toBe(['Caixa', 'Fechamento'])
        ->and($sheet->rows[0]->salary)->toBe('2.200,00')
        ->and($sheet->rows[0]->hiredOn)->toBe('01/02/2024');
});

it('reads a CSV saved by Excel in Portuguese (semicolon, BOM, quoted commas)', function () {
    $csv = "\xEF\xBB\xBFNome;Cargo;Competências\r\n\"Silva, Ana\";Atendente;\"Caixa, Abertura\"\r\n";

    $row = (new SheetParser)->parse($csv)->rows[0];

    expect($row->name)->toBe('Silva, Ana')
        ->and($row->skills)->toBe(['Caixa', 'Abertura']);
});

it('converts old Windows-1252 CSV files to UTF-8', function () {
    $csv = mb_convert_encoding("Nome;Cargo\nJosé;Padeiro\n", 'Windows-1252', 'UTF-8');

    expect((new SheetParser)->parse($csv)->rows[0]->name)->toBe('José');
});

it('accepts a plain list of names', function () {
    $sheet = (new SheetParser)->parse("Ana\nBruno\nCarla\n");

    expect(array_map(fn ($row) => $row->name, $sheet->rows))->toBe(['Ana', 'Bruno', 'Carla']);
});

it('refuses sheets above the row limit', function () {
    $text = implode("\n", array_map(fn (int $i) => "Pessoa {$i}", range(1, SheetParser::MAX_ROWS + 1)));

    (new SheetParser)->parse($text);
})->throws(SheetTooLarge::class);

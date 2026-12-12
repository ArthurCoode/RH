<?php

namespace App\Http\Controllers;

use App\Domain\Employees\Import\SheetParser;
use App\Domain\Employees\Models\Employee;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modelo de planilha para a importação da equipe. Separado por ";" e com BOM,
 * que é o que o Excel em português abre direto, com acentos certos.
 */
class EmployeeTemplateController extends Controller
{
    public function __invoke(): Response
    {
        Gate::authorize('create', Employee::class);

        $rows = [
            SheetParser::TEMPLATE_HEADER,
            ['Maria da Silva', 'Atendente', '42', 'Caixa, Abertura', '2.200,00', '10/03/2024'],
            ['João Souza', 'Repositor', '36', 'Estoque', '', ''],
        ];

        $csv = "\xEF\xBB\xBF".implode("\r\n", array_map(fn (array $row) => implode(';', $row), $rows))."\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="modelo-equipe-rh-na-mao.csv"',
        ]);
    }
}

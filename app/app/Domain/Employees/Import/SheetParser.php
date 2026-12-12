<?php

namespace App\Domain\Employees\Import;

/**
 * Lê o texto colado do Excel/Google Planilhas (separado por tabulação) ou um
 * CSV (separado por ";" ou ","). A primeira linha pode ser o cabeçalho; sem
 * cabeçalho, vale a ordem do modelo: nome, cargo, horas, competências,
 * salário, admissão. Só o nome é obrigatório.
 */
final class SheetParser
{
    public const int MAX_ROWS = 500;

    /** Colunas do modelo, na ordem. */
    public const array COLUMNS = ['name', 'role_title', 'weekly_hours', 'skills', 'salary', 'hired_on'];

    public const array TEMPLATE_HEADER = ['Nome', 'Cargo', 'Horas por semana', 'Competências', 'Salário', 'Admissão'];

    /** Palavras do cabeçalho (sem acento, minúsculas) → coluna. */
    private const array HEADER_ALIASES = [
        'name' => ['nome', 'funcionario', 'colaborador', 'nome completo'],
        'role_title' => ['cargo', 'funcao'],
        'weekly_hours' => ['horas', 'horas por semana', 'horas semanais', 'carga horaria', 'jornada'],
        'skills' => ['competencias', 'competencia', 'habilidades', 'setores', 'setor'],
        'salary' => ['salario', 'salario mensal'],
        'hired_on' => ['admissao', 'data de admissao'],
    ];

    /**
     * @throws SheetTooLarge
     */
    public function parse(string $text): ParsedSheet
    {
        $text = str_replace(["\r\n", "\r"], "\n", $this->toUtf8($text));
        $text = (string) preg_replace('/^\xEF\xBB\xBF/', '', $text);

        $lines = explode("\n", $text);
        $delimiter = $this->detectDelimiter($lines);

        $table = [];

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = $delimiter === null ? [$line] : str_getcsv($line, $delimiter, '"', '');
            $table[$index + 1] = array_map(fn (?string $cell) => trim((string) $cell), $cells);
        }

        if ($table === []) {
            return new ParsedSheet([], false);
        }

        $firstLine = array_key_first($table);
        $mapping = $this->headerMapping($table[$firstLine]);
        $hasHeader = $mapping !== null;

        if ($hasHeader) {
            unset($table[$firstLine]);
        }

        $mapping ??= array_flip(self::COLUMNS);

        if (count($table) > self::MAX_ROWS) {
            throw new SheetTooLarge(count($table));
        }

        $rows = [];

        foreach ($table as $line => $cells) {
            $cell = fn (string $column): string => isset($mapping[$column]) ? ($cells[$mapping[$column]] ?? '') : '';

            if (implode('', $cells) === '') {
                continue;
            }

            $rows[] = new SheetRow(
                line: $line,
                name: $cell('name'),
                roleTitle: $cell('role_title'),
                weeklyHours: $cell('weekly_hours'),
                skills: $this->splitSkills($cell('skills')),
                salary: $cell('salary'),
                hiredOn: $cell('hired_on'),
            );
        }

        return new ParsedSheet($rows, $hasHeader);
    }

    /**
     * Tabulação (colado de planilha) > ";" (CSV do Excel em português) > ",".
     *
     * @param  list<string>  $lines
     */
    private function detectDelimiter(array $lines): ?string
    {
        $sample = implode("\n", array_slice($lines, 0, 20));

        if (str_contains($sample, "\t")) {
            return "\t";
        }

        $semicolons = substr_count($sample, ';');
        $commas = substr_count($sample, ',');

        if ($semicolons === 0 && $commas === 0) {
            return null;
        }

        return $semicolons >= $commas ? ';' : ',';
    }

    /**
     * @param  list<string>  $cells
     * @return array<string, int>|null coluna → posição; null se não for cabeçalho
     */
    private function headerMapping(array $cells): ?array
    {
        $mapping = [];

        foreach ($cells as $position => $cell) {
            $normalized = $this->normalizeHeader($cell);

            foreach (self::HEADER_ALIASES as $column => $aliases) {
                if (! isset($mapping[$column]) && in_array($normalized, $aliases, true)) {
                    $mapping[$column] = $position;
                }
            }
        }

        return isset($mapping['name']) ? $mapping : null;
    }

    private function normalizeHeader(string $cell): string
    {
        $ascii = strtr(mb_strtolower(trim($cell)), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c',
        ]);

        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^a-z ]+/', ' ', $ascii)));
    }

    /**
     * "Caixa, Abertura" / "Caixa; Abertura" / "Caixa / Abertura" → ['Caixa', 'Abertura'].
     *
     * @return list<string>
     */
    private function splitSkills(string $cell): array
    {
        $parts = preg_split('/\s*[,;\/|]\s*/u', $cell) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part) => $part !== ''));
    }

    /**
     * CSV salvo pelo Excel antigo vem em Windows-1252; o resto já é UTF-8.
     */
    private function toUtf8(string $text): string
    {
        return mb_check_encoding($text, 'UTF-8') ? $text : (string) mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
}

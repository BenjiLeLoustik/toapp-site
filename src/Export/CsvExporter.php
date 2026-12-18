<?php

declare(strict_types=1);

namespace App\Export;

use NeoPHP\Component\Http\Response\Response;

class CsvExporter
{
    private const SEPARATOR = ';';

    private const BOM = "\u{FEFF}";

    private const FORMULA_PATTERN = '/^[=+\-@\t\r]/';

    public function response(string $name, array $headers, iterable $rows): Response
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $headers, self::SEPARATOR, '"', '');

        foreach ($rows as $row) {
            fputcsv($stream, array_map($this->cell(...), $row), self::SEPARATOR, '"', '');
        }

        rewind($stream);
        $content = self::BOM . stream_get_contents($stream);
        fclose($stream);

        return new Response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s-%s.csv"', $name, date('Y-m-d')),
            'Cache-Control' => 'no-store',
        ]);
    }

    private function cell(mixed $value): string
    {
        $value = (string) $value;

        return !is_numeric($value) && preg_match(self::FORMULA_PATTERN, $value) === 1 ? "'" . $value : $value;
    }
}

<?php

namespace App\Admin\Showcase\Spreadsheets;

/**
 * The workbooks of the spreadsheet examples: JSON files of
 * resources/showcase/sheets/{en,ru}/, written with the session of
 *
 * @dskripchenko/sheet so that every formula carries the value the engine
 * computed. A Russian panel gets the Russian copy of a workbook.
 */
final class SheetSamples
{
    /** The workbook as the JSON string a `Sheet` field holds. */
    public static function book(string $name): string
    {
        $locale = app()->getLocale() === 'ru' ? 'ru' : 'en';

        return (string) file_get_contents(resource_path("showcase/sheets/{$locale}/{$name}.json"));
    }

    /**
     * What a submitted workbook holds: its sheets, its filled cells and how
     * many of them are formulas.
     *
     * @return array{sheets: int, cells: int, formulas: int}
     */
    public static function summary(mixed $workbook): array
    {
        $book = is_string($workbook) ? json_decode($workbook, true) : $workbook;
        $summary = ['sheets' => 0, 'cells' => 0, 'formulas' => 0];

        foreach ((array) ($book['sheets'] ?? []) as $sheet) {
            $summary['sheets']++;
            foreach ((array) ($sheet['cells'] ?? []) as $cell) {
                $summary['cells']++;
                $summary['formulas'] += isset($cell['f']) ? 1 : 0;
            }
        }

        return $summary;
    }

    /** The value a formula last produced in one cell of a workbook's first sheet, or null. */
    public static function value(mixed $workbook, string $cell): int|float|string|bool|null
    {
        $book = is_string($workbook) ? json_decode($workbook, true) : $workbook;

        return $book['sheets'][0]['cells'][$cell]['v'] ?? null;
    }
}

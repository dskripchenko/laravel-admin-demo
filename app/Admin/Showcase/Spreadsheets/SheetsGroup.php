<?php

namespace App\Admin\Showcase\Spreadsheets;

use App\Admin\Showcase\ShowcaseGroup;

final class SheetsGroup extends ShowcaseGroup
{
    public static function key(): string
    {
        return 'sheets';
    }

    public static function title(): string
    {
        return 'Spreadsheets';
    }

    public static function about(): string
    {
        return 'A spreadsheet as a form field: formulas, charts, validation, .xlsx files, in a form and in a record.';
    }

    public static function icon(): string
    {
        return 'table-2';
    }

    public static function screens(): array
    {
        return [
            SheetEditorScreen::class,
            SheetVariantsScreen::class,
            SheetRecordsScreen::class,
        ];
    }

    public static function resources(): array
    {
        return [PlanResource::class];
    }
}

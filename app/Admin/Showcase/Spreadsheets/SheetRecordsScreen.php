<?php

namespace App\Admin\Showcase\Spreadsheets;

use App\Admin\Showcase\Grids\GridShowcaseScreen;
use App\Models\Plan;
use Dskripchenko\LaravelAdmin\Layout\Layout;

/**
 * Spreadsheets › In a record: departments' budgets, each a row of the
 * `plans` table with its workbook in a text column. The list, the create
 * and edit forms and the record's page come from one resource.
 */
final class SheetRecordsScreen extends GridShowcaseScreen
{
    public static function slug(): string
    {
        return 'showcase-sheets-records';
    }

    public static function group(): string
    {
        return 'sheets';
    }

    public static function icon(): string
    {
        return 'wallet';
    }

    protected static function resource(): string
    {
        return PlanResource::class;
    }

    protected static function openLink(): array
    {
        return ['Open the budgets', 'wallet'];
    }

    public function name(): string
    {
        return __('In a record');
    }

    public function description(): ?string
    {
        return __('A spreadsheet in a column of a table: the list, the form and the view page of one resource.');
    }

    protected function sourceClasses(): array
    {
        return [PlanResource::class, Plan::class];
    }

    protected function demo(): array
    {
        return [
            Layout::block(__('What to try'), [
                Layout::markdown(__('Open a budget: its page shows the workbook read-only with the sheet tabs, charts and formats. **Edit** it, change a figure on the *Assumptions* tab and save, then open the page again. The editors can change the records, the viewer only looks. The `workbook` column holds the spreadsheet as JSON, and `Sheet::maxSize()` keeps it within the column; the resource has no code of its own for the spreadsheet: the `Sheet` field is a field like any other.')),
            ])->icon('lightbulb'),
            Layout::resourceIndex(PlanResource::class),
        ];
    }
}

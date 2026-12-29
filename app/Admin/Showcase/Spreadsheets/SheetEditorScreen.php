<?php

namespace App\Admin\Showcase\Spreadsheets;

use App\Admin\Showcase\ShowcaseScreen;
use Dskripchenko\LaravelAdmin\Action\Button;
use Dskripchenko\LaravelAdmin\Field\Field;
use Dskripchenko\LaravelAdmin\Field\Sheet;
use Dskripchenko\LaravelAdmin\Field\ValidationRulesExporter;
use Dskripchenko\LaravelAdmin\Layout\Layout;

/**
 * Spreadsheets › Editor: the whole spreadsheet as one form field. The value
 * is the workbook as JSON in an ordinary text column; the rule the field
 * exports checks its shape and size on the server.
 */
final class SheetEditorScreen extends ShowcaseScreen
{
    public static function slug(): string
    {
        return 'showcase-sheets-editor';
    }

    public static function group(): string
    {
        return 'sheets';
    }

    public static function icon(): string
    {
        return 'table-2';
    }

    public static function badge(): ?string
    {
        return 'new';
    }

    public function name(): string
    {
        return __('Spreadsheet editor');
    }

    public function description(): ?string
    {
        return __('The Sheet field: formulas, number formats, conditional formats, validation, charts, and .xlsx and CSV files.');
    }

    public function query(mixed ...$params): array
    {
        return ['budget' => SheetSamples::book('budget')];
    }

    /**
     * The field: the form and its rules in one place.
     *
     * @return list<Field>
     */
    private function fields(): array
    {
        return [
            Sheet::make('budget')
                ->title(__('Budget'))
                ->height(620)
                ->currency('$')
                ->fileName('budget')
                ->maxSize(512 * 1024)
                ->required(),
        ];
    }

    protected function demo(): array
    {
        return [
            Layout::block(__('What to try'), [
                Layout::markdown(__("Change **Quarterly growth** on the *Assumptions* tab: every quarter of the budget, the totals, the margin and the chart follow, because the formulas read it by the name `Growth`.\n\n- Type `=` in a cell to start a formula; click cells to insert their references.\n- Drag the fill handle in the corner of a selection to continue a series.\n- Select cells and use the toolbar for number formats, colours, borders and merging.\n- The *Margin* row has conditional formats, the *Total* column data bars; the growth cell and the price cells refuse values outside their range.\n- **Open** a `.xlsx` or CSV file from your computer, **Save** the table as `.xlsx` or CSV.\n\nThe changes live in your browser until you press **Submit**; the server checks the workbook and the table is restored when you reload.")),
            ])->icon('lightbulb'),
            Layout::rows($this->fields()),
        ];
    }

    public function commandBar(): array
    {
        return [Button::make(__('Submit'))->method('submit')->primary()->icon('send')];
    }

    /**
     * Checks the workbook with the rule the field exports: a JSON object with
     * `"version": 1`, from 1 to 256 uniquely named sheets, within the size
     * cap. The editor's own parser refuses what is wrong inside a cell.
     *
     * @param  array<string, mixed>  $state
     */
    public function submit(array $state): array
    {
        $data = validator($state, ValidationRulesExporter::export($this->fields()))->validate();
        $summary = SheetSamples::summary($data['budget']);

        return ['message' => __('Valid! :sheets sheets, :cells filled cells, :formulas of them formulas.', $summary)];
    }
}

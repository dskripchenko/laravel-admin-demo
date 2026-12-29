<?php

namespace App\Admin\Showcase\Spreadsheets;

use App\Admin\Showcase\ShowcaseScreen;
use Dskripchenko\LaravelAdmin\Action\Button;
use Dskripchenko\LaravelAdmin\Field\Field;
use Dskripchenko\LaravelAdmin\Field\Input;
use Dskripchenko\LaravelAdmin\Field\Sheet;
use Dskripchenko\LaravelAdmin\Field\ValidationRulesExporter;
use Dskripchenko\LaravelAdmin\Infolist\SheetEntry;
use Dskripchenko\LaravelAdmin\Layout\Layout;

/**
 * Spreadsheets › Variants: one field, set up for four jobs. A table as an
 * input in an order form (the interface stripped to the grid), a report the
 * user may look at and copy but not change, a timesheet with its own
 * currency and file name, and the same values on a view page.
 */
final class SheetVariantsScreen extends ShowcaseScreen
{
    public static function slug(): string
    {
        return 'showcase-sheets-variants';
    }

    public static function group(): string
    {
        return 'sheets';
    }

    public static function icon(): string
    {
        return 'layout-grid';
    }

    public function name(): string
    {
        return __('Variants');
    }

    public function description(): ?string
    {
        return __('A table as an input of a form, a read-only report, a timesheet, and the view-page entry.');
    }

    public function query(mixed ...$params): array
    {
        return [
            'customer' => 'Northwind Traders',
            'items' => SheetSamples::book('price-list'),
            'report' => SheetSamples::book('sales'),
            'timesheet' => SheetSamples::book('timesheet'),
        ];
    }

    /**
     * The fields: the form and its rules in one place.
     *
     * @return list<Field>
     */
    private function fields(): array
    {
        return [
            Input::make('customer')->title(__('Customer'))->required(),
            // A grid as an input: no toolbar, formula bar, tabs or status bar.
            Sheet::make('items')
                ->title(__('Order lines'))
                ->help(__('Pick a category from the list; the quantity and the discount are checked as you type.'))
                ->toolbar(false)->formulaBar(false)->tabs(false)->statusBar(false)
                ->height(330)
                ->required(),
            // A viewer: scroll, select, copy and switch sheets, but no edits.
            Sheet::make('report')
                ->title(__('Sales report'))
                ->readonly()
                ->height(480),
            Sheet::make('timesheet')
                ->title(__('Timesheet'))
                ->currency('€')
                ->fileName('timesheet-week-14')
                ->height(480),
        ];
    }

    protected function demo(): array
    {
        [$customer, $items, $report, $timesheet] = $this->fields();

        return [
            Layout::tabs([
                __('Data entry') => [Layout::rows([$customer, $items])],
                __('Read-only report') => [Layout::rows([$report])],
                __('Timesheet') => [Layout::rows([$timesheet])],
            ]),
            Layout::block(__('The same values, read-only'), [
                Layout::infolist([
                    SheetEntry::make('items')->label(__('Order lines'))->height(300)->tabs(false)->formulaBar(false),
                    SheetEntry::make('report')->label(__('Sales report'))->height(380),
                ]),
            ])->icon('eye')
                ->description(__('SheetEntry: what a view page shows, with the same options for the height, the tabs and the formula bar. It follows the form as you edit it.')),
        ];
    }

    public function commandBar(): array
    {
        return [Button::make(__('Submit'))->method('submit')->primary()->icon('send')];
    }

    /**
     * Checks the order with the rules the fields export and reads the total
     * the table computed, the way a server would take a figure out of a
     * submitted workbook.
     *
     * @param  array<string, mixed>  $state
     */
    public function submit(array $state): array
    {
        $data = validator($state, ValidationRulesExporter::export($this->fields()))->validate();
        $summary = SheetSamples::summary($data['items']);
        $total = SheetSamples::value($data['items'], 'F11');

        return ['message' => __('Order for :customer accepted: :cells cells, to pay :total.', [
            'customer' => $data['customer'],
            'cells' => $summary['cells'],
            'total' => is_numeric($total) ? number_format((float) $total, 2) : '-',
        ])];
    }
}

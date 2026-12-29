<?php

namespace Tests\Feature;

use App\Admin\Showcase\Spreadsheets\SheetSamples;
use App\Admin\Showcase\Spreadsheets\SheetsGroup;
use App\Models\Plan;
use Dskripchenko\LaravelAdmin\Field\Sheet;
use Illuminate\Support\Facades\Validator;

class ShowcaseSheetsTest extends DemoTestCase
{
    public function test_every_spreadsheet_screen_opens_for_each_role(): void
    {
        foreach (['viewer', 'editor', 'admin'] as $role) {
            $this->loginAs($role);
            foreach (SheetsGroup::screens() as $screen) {
                $this->getJson('/api/admin/'.$screen::slug().'/state')->assertOk();
            }
            $this->postJson('/api/admin/auth/logout');
        }
    }

    public function test_every_sample_workbook_is_valid_in_both_languages_and_free_of_errors(): void
    {
        $names = collect(glob(resource_path('showcase/sheets/en/*.json')))->map(fn (string $path) => basename($path, '.json'));
        $this->assertGreaterThanOrEqual(8, $names->count());

        foreach (['en', 'ru'] as $locale) {
            app()->setLocale($locale);
            foreach ($names as $name) {
                $json = SheetSamples::book($name);
                $this->assertNotSame('', $json, "{$locale}/{$name}");
                $this->assertTrue(Validator::make(['book' => $json], ['book' => [Sheet::rule()]])->passes(), "{$locale}/{$name}");

                foreach (json_decode($json, true)['sheets'] as $sheet) {
                    foreach ($sheet['cells'] ?? [] as $address => $cell) {
                        $this->assertArrayNotHasKey('e', $cell, "{$locale}/{$name}: {$sheet['name']}!{$address}");
                    }
                }
            }
        }
        app()->setLocale('en');
    }

    public function test_the_russian_workbooks_are_translated(): void
    {
        app()->setLocale('ru');
        $this->assertStringContainsString('Бюджет', SheetSamples::book('budget'));
        app()->setLocale('en');
        $this->assertStringContainsString('Budget by quarter', SheetSamples::book('budget'));
    }

    public function test_the_editor_screen_checks_the_workbook_on_the_server(): void
    {
        $this->loginAs('viewer');
        $state = $this->getJson('/api/admin/showcase-sheets-editor/state')->assertOk()->json('payload.state');
        $this->assertIsString($state['budget']);

        $message = $this->postJson('/api/admin/showcase-sheets-editor/runMethod', ['method' => 'submit', 'payload' => $state])
            ->assertOk()->json('payload.message');
        $this->assertStringContainsString('2 sheets', $message);
        $this->assertStringContainsString('formulas', $message);

        foreach ([
            '' => 'empty',
            'not json' => 'not JSON',
            json_encode(['version' => 2, 'sheets' => [['name' => 'A']]]) => 'unknown version',
            json_encode(['version' => 1, 'sheets' => []]) => 'no sheets',
            json_encode(['version' => 1, 'sheets' => [['name' => 'A'], ['name' => 'A']]]) => 'repeated sheet name',
        ] as $budget => $why) {
            $this->postJson('/api/admin/showcase-sheets-editor/runMethod', ['method' => 'submit', 'payload' => ['budget' => (string) $budget]])
                ->assertStatus(422, $why);
        }
    }

    public function test_the_workbook_over_the_size_cap_is_refused(): void
    {
        $this->loginAs('viewer');
        $big = json_encode(['version' => 1, 'sheets' => [['name' => 'A', 'cells' => ['A1' => ['v' => str_repeat('x', 600 * 1024)]]]]]);

        $this->postJson('/api/admin/showcase-sheets-editor/runMethod', ['method' => 'submit', 'payload' => ['budget' => $big]])
            ->assertStatus(422);
    }

    public function test_the_variants_screen_reads_the_total_out_of_the_submitted_table(): void
    {
        $this->loginAs('viewer');
        $state = $this->getJson('/api/admin/showcase-sheets-variants/state')->assertOk()->json('payload.state');

        $message = $this->postJson('/api/admin/showcase-sheets-variants/runMethod', ['method' => 'submit', 'payload' => $state])
            ->assertOk()->json('payload.message');

        $this->assertStringContainsString('Northwind Traders', $message);
        $this->assertStringContainsString('1,943.64', $message);

        $this->postJson('/api/admin/showcase-sheets-variants/runMethod', ['method' => 'submit', 'payload' => ['customer' => ''] + $state])
            ->assertStatus(422);
    }

    public function test_the_budgets_list_their_records_and_keep_the_workbook(): void
    {
        $this->loginAs('admin');
        $this->assertSame(4, $this->postJson('/api/admin/showcase-sheet-plans/search', [])->assertOk()->json('payload.meta.total'));

        $plan = Plan::query()->where('department', 'Marketing')->firstOrFail();
        $this->assertSame(2, SheetSamples::summary($plan->workbook)['sheets']);
        $this->assertSame(
            json_decode(SheetSamples::book('plan-marketing'), true)['sheets'][0]['cells']['F7']['v'],
            SheetSamples::value($plan->workbook, 'F7'),
        );
    }

    public function test_an_editor_saves_a_workbook_and_a_viewer_cannot(): void
    {
        $plan = Plan::query()->firstOrFail();
        $edited = json_decode($plan->workbook, true);
        $edited['sheets'][0]['cells']['B4']['v'] = 99999;
        $payload = ['id' => $plan->id, 'name' => $plan->name, 'department' => $plan->department, 'year' => $plan->year, 'status' => 'draft', 'workbook' => json_encode($edited)];

        $this->loginAs('viewer');
        $this->postJson('/api/admin/showcase-sheet-plans/update', $payload)->assertForbidden();
        $this->postJson('/api/admin/auth/logout');

        $this->loginAs('editor');
        $this->postJson('/api/admin/showcase-sheet-plans/update', $payload)->assertOk();
        $this->assertSame(99999, json_decode($plan->fresh()->workbook, true)['sheets'][0]['cells']['B4']['v']);
        $this->assertSame('draft', $plan->fresh()->status->value);

        $this->postJson('/api/admin/showcase-sheet-plans/update', ['workbook' => '{"version":1,"sheets":[]}'] + $payload)->assertStatus(422);
    }
}

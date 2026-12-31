<?php

namespace Tests\Feature;

use App\Processes\OrderFulfilment;
use Dskripchenko\LaravelAdmin\Models\AdminUser;
use Dskripchenko\LaravelAdminWiki\Models\Page;
use Dskripchenko\LaravelAdminWiki\Services\PageHelp;
use Dskripchenko\LaravelProcessEngine\Facades\Processes;
use Dskripchenko\ProcessEngine\Actor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The processes, the wiki and the mascot added by the sister packages: after
 * a reset they have data to show, and each role sees only what it may.
 */
class SisterPacksTest extends DemoTestCase
{
    /** @return list<string> */
    private function menuKeys(): array
    {
        $keys = [];
        $walk = function (array $nodes) use (&$walk, &$keys): void {
            foreach ($nodes as $node) {
                $keys[] = $node['key'];
                $walk($node['children'] ?? []);
            }
        };
        $walk($this->getJson('/api/admin/system/menu')->assertOk()->json('payload.items'));

        return $keys;
    }

    public function test_the_menu_leads_to_the_processes_the_wiki_and_the_mascot(): void
    {
        $this->loginAs('admin');

        $this->assertEqualsCanonicalizing(
            ['processes', 'resource.process-instances', 'resource.process-incidents', 'resource.process-definitions', 'screen.wiki', 'screen.mascot', 'mascot-settings'],
            array_values(array_intersect($this->menuKeys(), [
                'processes', 'resource.process-instances', 'resource.process-incidents', 'resource.process-definitions',
                'screen.wiki', 'screen.mascot', 'mascot-settings',
            ])),
        );
    }

    public function test_the_seeded_orders_stand_in_different_places_of_the_process(): void
    {
        $this->loginAs('admin');

        $total = $this->postJson('/api/admin/process-instances/search', [])->assertOk()->json('payload.meta.total');
        $this->assertSame(13, $total);

        $statuses = DB::table('pe_instances')->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        // Four wait for the warehouse, two are on the way, two stand on an incident.
        $this->assertSame(8, (int) $statuses['running']);
        // Delivered three times, refused by the bank once, cancelled once.
        $this->assertSame(5, (int) $statuses['completed']);

        // The incidents an operator has to settle: two orders the warehouse could not supply.
        $open = $this->postJson('/api/admin/process-incidents/search', [])->assertOk()->json('payload.data');
        $this->assertCount(2, array_filter($open, fn (array $incident) => $incident['status'] === 'open'));
        $this->assertStringContainsString('out_of_stock', $open[0]['message']);
    }

    public function test_an_operator_settles_an_incident_with_a_reason(): void
    {
        $this->loginAs('admin');
        $incident = DB::table('pe_incidents')->where('status', 'open')->first();

        $actor = Actor::user('1');
        Processes::resolveIncident($incident->id, $actor, 'Stock arrived', 'resolved');

        $this->assertSame('resolved', DB::table('pe_incidents')->where('id', $incident->id)->value('status'));
    }

    public function test_a_process_can_be_started_by_hand(): void
    {
        $instance = Processes::start(OrderFulfilment::class, ['order' => 'DEMO-9', 'customer' => 'Test', 'card' => 'ok', 'backordered' => false]);

        $this->assertContains('packing', $instance->active());
    }

    public function test_the_roles_see_the_processes_they_are_given(): void
    {
        foreach (['admin' => true, 'viewer' => true, 'editor' => false] as $role => $sees) {
            $this->loginAs($role);
            $response = $this->postJson('/api/admin/process-instances/search', []);
            $sees ? $response->assertOk() : $response->assertForbidden();
            $this->postJson('/api/admin/auth/logout')->assertOk();
        }
    }

    public function test_the_wiki_has_a_space_and_pages_that_explain_screens(): void
    {
        $this->loginAs('editor');
        $this->postJson('/api/admin/wiki-spaces/search', [])->assertOk()->assertJsonPath('payload.meta.total', 1);

        $keys = Page::query()->whereNotNull('help_key')->pluck('help_key')->all();
        $this->assertEqualsCanonicalizing(
            ['dashboard', 'r/orders', 'r/process-instances', 'r/process-incidents', 'screens/mascot', 'screens/wiki'],
            $keys,
        );

        $user = AdminUser::query()->where('email', 'editor@demo.test')->firstOrFail();
        $card = app(PageHelp::class)->hint('r/process-incidents', $user);
        $this->assertSame('Incidents: what to do when a process waits for you', $card['title'] ?? null);
    }

    public function test_the_mascot_is_for_people_who_may_see_it(): void
    {
        $this->assertTrue(config('admin-mascot.lens'));

        $this->loginAs('editor');
        $this->assertContains('screen.mascot', $this->menuKeys());
        $this->assertNotContains('mascot-settings', $this->menuKeys());
    }

    public function test_the_personal_notes_are_readable_and_take_no_writes_on_the_stand(): void
    {
        $this->loginAs('editor');

        $this->assertTrue(Schema::hasTable('admin_mascot_notes'));
        $this->getJson('/api/admin/mascot_notes/index')->assertOk();
        $this->postJson('/api/admin/mascot_notes/store', ['text' => 'A note'])
            ->assertForbidden()
            ->assertJsonPath('payload.errorKey', 'demo_readonly');
        $this->assertSame(0, DB::table('admin_mascot_notes')->count());
    }
}

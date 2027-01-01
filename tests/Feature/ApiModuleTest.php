<?php

namespace Tests\Feature;

use Dskripchenko\LaravelAdmin\Http\AdminApi;
use Dskripchenko\LaravelApi\Services\Linter\LintIssue;
use Dskripchenko\LaravelApi\Services\Linter\OpenApiLinter;
use Illuminate\Support\Facades\Route;

/**
 * Everything the panel answers under `api/admin` goes through the laravel-api
 * module, so the reference at `/api/doc` lists it. A route of a package that
 * stays outside is an exception with a reason, named here.
 */
class ApiModuleTest extends DemoTestCase
{
    /** @var array<string, string> The routes that stand outside the module, and why. */
    private const OUTSIDE = [
        'api/admin/doc' => 'the reference itself',
        'api/admin/doc/specs/{version}.json' => 'the reference itself',
        'api/admin/mascot/pack/{id}/{hash}' => 'a public drawing, fetched by the sign-in page before anyone has signed in',
    ];

    public function test_only_the_documented_routes_stand_outside_the_module(): void
    {
        $outside = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            // The routes of the module carry its key in their action.
            if (str_starts_with($route->uri(), 'api/admin/') && ! array_key_exists('laravel-api', $route->getAction())) {
                $outside[] = $route->uri();
            }
        }

        $this->assertEqualsCanonicalizing(array_keys(self::OUTSIDE), array_values(array_unique($outside)));
    }

    public function test_the_packs_serve_their_actions_as_controllers_of_the_module(): void
    {
        AdminApi::clearCache();
        $controllers = array_keys(AdminApi::getPreparedMethods()['controllers']);

        $this->assertEqualsCanonicalizing(
            ['jobs_failed', 'jobs_batches', 'media', 'board_sync'],
            array_values(array_intersect($controllers, ['jobs_failed', 'jobs_batches', 'media', 'board_sync'])),
        );
    }

    public function test_the_old_addresses_of_the_packs_are_gone(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/admin/boards/1/snapshot')->assertNotFound();
        $this->postJson('/api/admin/system/jobs/batches/cancel')->assertNotFound();
        $this->postJson('/api/admin/media/library/upload')->assertNotFound();
    }

    public function test_the_linter_finds_nothing_to_say(): void
    {
        AdminApi::clearCache();

        $issues = (new OpenApiLinter)->lintVersionList(['admin' => AdminApi::class]);

        $this->assertSame([], array_map(
            static fn (LintIssue $i): string => "{$i->severity} {$i->rule} {$i->where}: {$i->message}",
            $issues,
        ));
    }
}

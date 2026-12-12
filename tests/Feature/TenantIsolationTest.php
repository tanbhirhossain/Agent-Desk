<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\TenantAwareJob;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Workspace;
use App\Tenancy\TenantCache;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_reads_and_creates_are_scoped_to_the_active_tenant(): void
    {
        $tenantA = $this->tenant('northwind');
        $tenantB = $this->tenant('contoso');
        $context = app(TenantContext::class);

        $workspaceA = $context->run($tenantA->id, fn () => Workspace::create([
            'name' => 'Northwind Support',
            'slug' => 'support',
        ]));
        $workspaceB = $context->run($tenantB->id, fn () => Workspace::create([
            'name' => 'Contoso Support',
            'slug' => 'support',
        ]));

        $context->run($tenantA->id, function () use ($context, $tenantA, $tenantB, $workspaceA, $workspaceB): void {
            $this->assertSame([$workspaceA->id], Workspace::query()->pluck('id')->all());
            $this->assertNull(Workspace::query()->find($workspaceB->id));

            $spoofedWorkspace = new Workspace(['name' => 'Spoof Attempt', 'slug' => 'spoof-attempt']);
            $spoofedWorkspace->forceFill(['tenant_id' => $tenantB->id]);
            $spoofedWorkspace->save();

            $this->assertSame($tenantA->id, $spoofedWorkspace->tenant_id);
            $this->assertSame([$workspaceA->id, $spoofedWorkspace->id], Workspace::query()->orderBy('id')->pluck('id')->all());
            $this->assertSame($tenantA->id, $context->tenantId());
        });

        $context->run($tenantB->id, function () use ($workspaceA, $workspaceB): void {
            $this->assertSame([$workspaceB->id], Workspace::query()->pluck('id')->all());
            $this->assertNull(Workspace::query()->find($workspaceA->id));
        });
    }

    public function test_tenant_owned_queries_fail_closed_without_a_tenant_context(): void
    {
        $this->tenant('no-context');

        $this->assertSame(0, Workspace::query()->count());

        $this->expectException(LogicException::class);
        Workspace::create(['name' => 'No Context', 'slug' => 'no-context']);
    }

    public function test_membership_middleware_sets_only_an_active_member_tenant(): void
    {
        $tenantA = $this->tenant('member-tenant');
        $tenantB = $this->tenant('other-tenant');
        $user = User::factory()->create();
        $user->tenants()->attach($tenantA->id, ['role' => 'owner', 'status' => 'active']);

        Route::middleware(['web', 'auth', 'tenant'])
            ->get('/_tenant-isolation-test/{tenant}', function () {
                return response()->json([
                    'tenant_id' => app(TenantContext::class)->requireTenantId(),
                ]);
            });

        $this->actingAs($user)
            ->get('/_tenant-isolation-test/'.$tenantA->slug)
            ->assertOk()
            ->assertExactJson(['tenant_id' => $tenantA->id]);

        $this->actingAs($user)
            ->get('/_tenant-isolation-test/'.$tenantB->slug)
            ->assertNotFound();
    }

    public function test_tenant_cache_keys_are_isolated_between_tenants(): void
    {
        $tenantA = $this->tenant('cache-a');
        $tenantB = $this->tenant('cache-b');
        $context = app(TenantContext::class);
        $cache = app(TenantCache::class);

        $context->run($tenantA->id, fn () => $cache->put('conversation:42', 'northwind', 60));
        $context->run($tenantB->id, fn () => $this->assertNull($cache->get('conversation:42')));
        $context->run($tenantB->id, fn () => $cache->put('conversation:42', 'contoso', 60));

        $this->assertSame('northwind', $context->run($tenantA->id, fn () => $cache->get('conversation:42')));
        $this->assertSame('contoso', $context->run($tenantB->id, fn () => $cache->get('conversation:42')));

        $context->run($tenantA->id, fn () => $cache->forget('conversation:42'));
        $context->run($tenantB->id, fn () => $cache->forget('conversation:42'));
    }

    public function test_tenant_file_paths_are_isolated_and_cannot_traverse(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        $tenantA = $this->tenant('files-a');
        $tenantB = $this->tenant('files-b');
        $context = app(TenantContext::class);
        $tenantStorage = app(TenantStorage::class);

        $context->run($tenantA->id, fn () => $tenantStorage->put('inbox/note.txt', 'northwind'));
        $context->run($tenantB->id, function () use ($tenantStorage): void {
            $this->assertFalse($tenantStorage->exists('inbox/note.txt'));
            $tenantStorage->put('inbox/note.txt', 'contoso');
        });

        $this->assertSame('northwind', $context->run($tenantA->id, fn () => $tenantStorage->get('inbox/note.txt')));
        $this->assertSame('contoso', $context->run($tenantB->id, fn () => $tenantStorage->get('inbox/note.txt')));

        $this->expectException(InvalidArgumentException::class);
        $context->run($tenantA->id, fn () => $tenantStorage->put('../outside.txt', 'blocked'));
    }

    public function test_tenant_aware_jobs_restore_their_context_and_restore_the_caller_context(): void
    {
        $tenantA = $this->tenant('job-a');
        $tenantB = $this->tenant('job-b');
        $context = app(TenantContext::class);
        TenantContextProbeJob::$observedTenantId = null;

        $context->run($tenantA->id, function () use ($context, $tenantA, $tenantB): void {
            $job = new TenantContextProbeJob($tenantB->id);
            $restoredJob = unserialize(serialize($job), ['allowed_classes' => true]);

            $this->assertInstanceOf(TenantContextProbeJob::class, $restoredJob);
            $this->assertSame($tenantB->id, $restoredJob->tenantId);
            Bus::dispatchSync($restoredJob);
            $this->assertSame($tenantA->id, $context->tenantId());
        });

        $this->assertSame($tenantB->id, TenantContextProbeJob::$observedTenantId);
        $this->assertNull($context->tenantId());
    }

    public function test_tenant_aware_jobs_cannot_be_constructed_without_context_or_explicit_tenant(): void
    {
        $this->expectException(LogicException::class);
        new TenantContextProbeJob;
    }

    public function test_bulk_writes_cannot_move_rows_between_tenants_and_safe_inserts_are_scoped(): void
    {
        $tenantA = $this->tenant('bulk-a');
        $tenantB = $this->tenant('bulk-b');
        $context = app(TenantContext::class);

        $context->run($tenantA->id, function () use ($context, $tenantA, $tenantB): void {
            Workspace::query()->insert([
                ['name' => 'Bulk Workspace', 'slug' => 'bulk'],
            ]);

            Workspace::query()->upsert(
                [['name' => 'Updated Workspace', 'slug' => 'bulk']],
                ['tenant_id', 'slug'],
                ['name'],
            );

            $workspace = Workspace::query()->where('slug', 'bulk')->firstOrFail();
            $this->assertSame('Updated Workspace', $workspace->name);
            $this->assertSame($tenantA->id, $workspace->tenant_id);

            try {
                Workspace::withoutGlobalScopes()
                    ->whereKey($workspace->id)
                    ->update(['tenant_id' => $tenantB->id]);
                $this->fail('A bulk update must not change tenant ownership.');
            } catch (LogicException $exception) {
                $this->assertStringContainsString('tenant_id', $exception->getMessage());
            }

            try {
                Workspace::query()->insert([
                    ['tenant_id' => $tenantB->id, 'name' => 'Spoofed Bulk', 'slug' => 'spoofed'],
                ]);
                $this->fail('A bulk insert must not accept another tenant ID.');
            } catch (LogicException $exception) {
                $this->assertStringContainsString('tenant_id', $exception->getMessage());
            }

            $this->assertSame($tenantA->id, $context->tenantId());
        });

        $this->assertSame(1, $context->run($tenantA->id, fn () => Workspace::query()->count()));
        $this->assertSame(0, $context->run($tenantB->id, fn () => Workspace::query()->count()));
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::create([
            'name' => str_replace('-', ' ', ucfirst($slug)),
            'slug' => $slug,
        ]);
    }
}

final class TenantContextProbeJob extends TenantAwareJob
{
    public static ?int $observedTenantId = null;

    public function handle(TenantContext $context): void
    {
        self::$observedTenantId = $context->requireTenantId();
    }
}

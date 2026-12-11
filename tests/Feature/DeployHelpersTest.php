<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeployHelpersTest extends TestCase
{
    use RefreshDatabase;

    public function test_deploy_setup_and_cron_return_404_when_keys_not_configured_or_invalid(): void
    {
        config()->set('app.deploy_key', null);
        config()->set('app.cron_key', null);

        $this->get(route('deploy.setup', ['key' => 'any']))->assertStatus(404);
        $this->get(route('deploy.cron', ['key' => 'any']))->assertStatus(404);

        config()->set('app.deploy_key', 'secret-setup-123');
        config()->set('app.cron_key', 'secret-cron-123');

        $this->get(route('deploy.setup', ['key' => 'wrong']))->assertStatus(404);
        $this->get(route('deploy.cron', ['key' => 'wrong']))->assertStatus(404);
    }

    public function test_deploy_setup_and_cron_succeed_with_valid_keys(): void
    {
        config()->set('app.deploy_key', 'secret-setup-123');
        config()->set('app.cron_key', 'secret-cron-123');

        $this->get(route('deploy.setup', ['key' => 'secret-setup-123']))
            ->assertOk()
            ->assertSee('Setup Hosting Aplikasi LAZ Al Azhar')
            ->assertSee('Migrasi database berhasil dijalankan');

        $this->getJson(route('deploy.cron', ['key' => 'secret-cron-123']))
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->getJson(route('deploy.cron', ['key' => 'secret-cron-123', 'clear_cache' => 1]))
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'cache_cleared' => true,
                'filesystems_local_serve' => false,
            ]);
    }

    public function test_deploy_setup_works_even_when_sessions_table_does_not_exist_yet(): void
    {
        config()->set('app.deploy_key', 'secret-setup-123');
        config()->set('session.driver', 'database');
        config()->set('cache.default', 'database');

        Schema::dropIfExists('sessions');
        Schema::dropIfExists('cache');

        $this->get(route('deploy.setup', ['key' => 'secret-setup-123']))
            ->assertOk()
            ->assertSee('Setup Hosting Aplikasi LAZ Al Azhar');
    }

    public function test_storage_fallback_route_serves_public_files_and_blocks_traversal(): void
    {
        Storage::disk('public')->put('test-folder/hello.txt', 'Assalamualaikum');

        $res = $this->get('/storage/test-folder/hello.txt');
        $res->assertOk();
        $this->assertSame('Assalamualaikum', file_get_contents($res->getFile()->getPathname()));

        $this->get('/storage/../../.env')->assertStatus(404);
        $this->get('/storage/not-found.png')->assertStatus(404);

        Storage::disk('public')->deleteDirectory('test-folder');
    }
}

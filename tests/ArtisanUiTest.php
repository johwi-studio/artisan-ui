<?php

namespace JohwiStudio\ArtisanUi\Tests;

use JohwiStudio\ArtisanUi\ArtisanUi;
use JohwiStudio\ArtisanUi\CommandRegistry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\Test;

class ArtisanUiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::command('demo:greet {name} {--shout} {--tag=*}', function (string $name) {
            $text = "Hello {$name}";
            $this->line($this->option('shout') ? strtoupper($text) : $text);
            $this->line('tags='.implode('|', $this->option('tag')));
        })->purpose('Greet someone');

        Artisan::command('demo:fail', fn () => 3)->purpose('Always fails');
    }

    protected function withoutVerifyingCsrf(): static
    {
        return $this->withoutMiddleware(array_filter([
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            'Illuminate\Foundation\Http\Middleware\PreventRequestForgery',
        ], 'class_exists'));
    }

    #[Test]
    public function it_renders_the_ui_with_grouped_commands(): void
    {
        $this->get('/artisan-ui')
            ->assertOk()
            ->assertSee('Artisan UI')
            ->assertSee('Cache \\u0026 Optimization', false)
            ->assertSee('demo:greet');
    }

    #[Test]
    public function it_runs_a_command_with_arguments_and_options(): void
    {
        $this->withoutVerifyingCsrf()
            ->postJson('/artisan-ui/run', [
                'command' => 'demo:greet',
                'arguments' => ['name' => 'Jaka'],
                'options' => ['shout' => true, 'tag' => "a, b\nc"],  // one value per line
            ])
            ->assertOk()
            ->assertJson(['command' => 'demo:greet', 'exit_code' => 0])
            ->assertJsonPath('output', fn ($out) => str_contains($out, 'HELLO JAKA') && str_contains($out, 'tags=a, b|c'));
    }

    #[Test]
    public function it_reports_non_zero_exit_codes_and_missing_arguments(): void
    {
        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', ['command' => 'demo:fail'])
            ->assertOk()->assertJson(['exit_code' => 3]);

        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', ['command' => 'demo:greet'])
            ->assertOk()->assertJson(['exit_code' => 1])
            ->assertJsonPath('output', fn ($out) => str_contains($out, 'Not enough arguments'));
    }

    #[Test]
    public function excluded_and_unknown_commands_cannot_be_run(): void
    {
        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', ['command' => 'tinker'])->assertNotFound();
        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', ['command' => 'nope:nope'])->assertNotFound();
    }

    #[Test]
    public function dangerous_commands_must_be_confirmed_by_the_server(): void
    {
        config(['artisan-ui.commands.dangerous' => ['demo:*']]);

        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', ['command' => 'demo:fail'])->assertStatus(422);
        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', ['command' => 'demo:fail', 'confirmed' => true])
            ->assertOk()->assertJson(['exit_code' => 3]);
    }

    #[Test]
    public function sensitive_values_are_redacted_in_the_log(): void
    {
        config(['artisan-ui.log.enabled' => true]);
        Artisan::command('demo:secret {--api-key=} {--name=}', fn () => 0);

        \Illuminate\Support\Facades\Log::spy()->shouldReceive('channel')->andReturnSelf();

        $this->withoutVerifyingCsrf()->postJson('/artisan-ui/run', [
            'command' => 'demo:secret',
            'options' => ['api-key' => 'super-secret', 'name' => 'visible'],
        ])->assertOk();

        \Illuminate\Support\Facades\Log::shouldHaveReceived('info')->withArgs(
            fn ($message, $context) => $context['parameters']['--api-key'] === '********'
                && $context['parameters']['--name'] === 'visible'
        );
    }

    #[Test]
    public function filters_are_rechecked_after_the_list_is_cached(): void
    {
        $registry = app(CommandRegistry::class);
        $this->assertNotNull($registry->find('demo:greet'));

        config(['artisan-ui.commands.exclude' => ['demo:*']]);
        $this->assertNull($registry->find('demo:greet'));
    }

    #[Test]
    public function the_only_list_restricts_commands(): void
    {
        config(['artisan-ui.commands.only' => ['demo:*']]);

        $names = array_keys(app(CommandRegistry::class)->commands());

        $this->assertSame(['demo:fail', 'demo:greet'], $names);
    }

    #[Test]
    public function commands_are_grouped_by_purpose(): void
    {
        $registry = app(CommandRegistry::class);

        $this->assertSame('Database', $registry->groupFor('migrate:fresh'));
        $this->assertSame('Code Generation', $registry->groupFor('make:model'));
        $this->assertSame('Demo', $registry->groupFor('demo:greet'));
        $this->assertSame('Other', $registry->groupFor('something'));
        $this->assertTrue($registry->isDangerous('migrate:fresh'));
    }

    #[Test]
    public function access_is_denied_outside_allowed_environments(): void
    {
        $this->app['env'] = 'production';

        $this->get('/artisan-ui')->assertForbidden();
    }

    #[Test]
    public function a_defined_gate_is_enforced(): void
    {
        Gate::define('viewArtisanUi', fn ($user = null) => false);
        $this->get('/artisan-ui')->assertForbidden();

        Gate::define('viewArtisanUi', fn ($user = null) => true);
        $this->get('/artisan-ui')->assertOk();
    }

    #[Test]
    public function ip_allowlist_is_enforced(): void
    {
        config(['artisan-ui.access.ips' => ['10.0.0.0/8']]);
        $this->get('/artisan-ui')->assertForbidden();

        config(['artisan-ui.access.ips' => ['127.0.0.1']]);
        $this->get('/artisan-ui')->assertOk();
    }

    #[Test]
    public function a_custom_auth_callback_overrides_config(): void
    {
        $this->app['env'] = 'production';
        ArtisanUi::auth(fn ($request) => $request->header('X-Admin') === 'yes');

        $this->get('/artisan-ui')->assertForbidden();
        $this->get('/artisan-ui', ['X-Admin' => 'yes'])->assertOk();
    }

    #[Test]
    #[DefineEnvironment('usesCustomPath')]
    public function the_route_path_is_configurable(): void
    {
        $this->get('/artisan-ui')->assertNotFound();
        $this->get('/tools/artisan')->assertOk();
    }

    protected function usesCustomPath($app): void
    {
        $app['config']->set('artisan-ui.path', 'tools/artisan');
    }

    #[Test]
    #[DefineEnvironment('disablesPackage')]
    public function no_routes_are_registered_when_disabled(): void
    {
        $this->get('/artisan-ui')->assertNotFound();
    }

    protected function disablesPackage($app): void
    {
        $app['config']->set('artisan-ui.enabled', false);
    }
}

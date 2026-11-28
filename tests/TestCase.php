<?php

namespace JohwiStudio\ArtisanUi\Tests;

use JohwiStudio\ArtisanUi\ArtisanUi;
use JohwiStudio\ArtisanUi\ArtisanUiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [ArtisanUiServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['env'] = 'local';
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('artisan-ui.log.enabled', false);
    }

    protected function tearDown(): void
    {
        ArtisanUi::auth(null);
        parent::tearDown();
    }
}

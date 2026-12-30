<?php

namespace BlackpigCreatif\Truchement\Tests;

use BlackpigCreatif\Truchement\Tests\Fixtures\Filament\AdminPanelProvider;
use BlackpigCreatif\Truchement\Tests\Fixtures\Livewire\BlockModal;
use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use BlackpigCreatif\Truchement\TruchementServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            ActionsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            TruchementServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Livewire::component('block-modal', BlockModal::class);
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'mysql');
        $app['config']->set('database.connections.mysql.charset', 'utf8mb4');
        $app['config']->set('database.connections.mysql.collation', 'utf8mb4_unicode_ci');

        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('app.fallback_locale', 'en');
        $app['config']->set('truchement.locales', ['en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch']);

        // Testbench's loadMigrationsFrom() migrates and rolls back around every test outside
        // RefreshDatabase's transaction, and MySQL then deadlocks on metadata locks.
        $app->afterResolving('migrator', fn (Migrator $migrator) => $migrator->path(__DIR__ . '/Fixtures/migrations'));
    }
}

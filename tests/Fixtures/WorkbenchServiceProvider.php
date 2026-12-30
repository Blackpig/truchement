<?php

namespace BlackpigCreatif\Truchement\Tests\Fixtures;

use BlackpigCreatif\Truchement\Tests\Fixtures\Models\User;
use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config([
            'auth.providers.users.model' => User::class,
            'truchement.locales' => ['en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch'],
            'app.fallback_locale' => 'en',
        ]);
    }
}

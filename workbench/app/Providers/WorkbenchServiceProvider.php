<?php

namespace Workbench\App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Models\User;

/**
 * Two imaginary sites with completely different looks. Same blocks, same content:
 * only the theme definition changes (see docs/theming.md).
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['auth.providers.users.model' => User::class]);

        config([
            'page-builder.theme' => 'editorial',
            'page-builder.themes' => [
                // Custom-CSS site: restyles through tokens only.
                'editorial' => [
                    'stylesheets' => ['/workbench-themes/editorial.css'],
                    'tokens' => [
                        'primary' => '#b4231a',
                        'on-primary' => '#fff8f0',
                        'font-heading' => 'Georgia, "Times New Roman", serif',
                        'font-body' => 'Georgia, serif',
                        'radius' => '0',
                    ],
                    'container_class' => 'site-container',
                ],
                // Bootstrap-style site: reuses its own component classes.
                'bootstrapish' => [
                    'stylesheets' => ['/workbench-themes/bootstrapish.css'],
                    'classes' => [
                        'button.primary' => 'btn btn-primary',
                        'button.secondary' => 'btn btn-secondary',
                        'button.outline' => 'btn btn-outline',
                        'heading' => 'display-heading',
                    ],
                    'container_class' => 'container',
                ],
            ],
        ]);
    }

    public function boot(): void
    {
        Route::get('/workbench-themes/{file}', fn (string $file) => response()->file(
            realpath(__DIR__.'/../../themes/'.basename($file)) ?: abort(404),
            ['Content-Type' => 'text/css'],
        ));
    }
}

<?php

namespace Trendyminds\StatamicToolkit;

use Statamic\Facades\Utility;
use Statamic\Providers\AddonServiceProvider;
use Trendyminds\StatamicToolkit\Http\Controllers\DatabaseExportController;

class ServiceProvider extends AddonServiceProvider
{
    public function bootAddon(): void
    {
        AdminChangesLock::register();

        Utility::extend(function () {
            Utility::register('database_export')
                ->title('Database Export')
                ->icon('download')
                ->description('Download a copy of the database as a .sql file.')
                ->view('statamic-toolkit::database-export')
                ->routes(function ($router) {
                    $router->post('download', DatabaseExportController::class)->name('download');
                });
        });
    }
}

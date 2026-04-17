<?php

namespace Modules\Crud;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CrudServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-crud-pages')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');
        Route::middleware('web')->group(dirname(__DIR__).'/src/routes/web.php');

        // Built-in demo resource: customers. Presets like 'admin' depend on
        // this being registered so /admin/panel/resources/customers works.
        ResourceRegistry::register(new ResourceManifest(
            resourceKey: 'customers',
            label: '客戶',
            modelClass: Models\Customer::class,
            fields: [
                'name'   => ['type' => 'string',  'required' => true,  'searchable' => true,  'sortable' => true,  'filterable' => true,  'rules' => ['required', 'string', 'max:255']],
                'phone'  => ['type' => 'string',                       'searchable' => true,                                         'rules' => ['nullable', 'string', 'max:50']],
                'email'  => ['type' => 'string',                       'searchable' => true,  'sortable' => true,  'filterable' => true,  'rules' => ['nullable', 'email', 'max:255']],
                'note'   => ['type' => 'text',                                                                                         'rules' => ['nullable', 'string']],
                'status' => ['type' => 'string',                                               'sortable' => true,  'filterable' => true,  'rules' => ['nullable', 'in:active,inactive']],
                'avatar' => ['type' => 'string',                                                                                       'rules' => ['nullable', 'string', 'max:500']],
            ],
        ));
    }
}

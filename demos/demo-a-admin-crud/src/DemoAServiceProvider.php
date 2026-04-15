<?php

namespace Demos\DemoAAdminCrud;

use Illuminate\Support\ServiceProvider;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;

class DemoAServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        ResourceRegistry::register(new ResourceManifest(
            resourceKey: 'customers',
            label: '客戶',
            modelClass: Customer::class,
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

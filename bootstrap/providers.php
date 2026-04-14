<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\CoreServiceProvider::class,
    Modules\Auth\AuthServiceProvider::class,
    Modules\Rbac\RbacServiceProvider::class,
    Modules\File\FileServiceProvider::class,
    Modules\Export\ExportServiceProvider::class,
    Modules\Seo\SeoServiceProvider::class,
    Modules\Tracking\TrackingServiceProvider::class,
    Modules\Crud\CrudServiceProvider::class,
];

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
    Modules\I18n\I18nServiceProvider::class,
    Modules\Content\ContentServiceProvider::class,
    Modules\Faq\FaqServiceProvider::class,
    Modules\Dashboard\DashboardServiceProvider::class,
    Modules\Settings\SettingsServiceProvider::class,
    Modules\Form\FormServiceProvider::class,
    Modules\Email\EmailServiceProvider::class,
    Modules\Line\LineServiceProvider::class,
    Modules\MessageLog\MessageLogServiceProvider::class,
    Modules\Workflow\WorkflowServiceProvider::class,
    Modules\FormBuilder\FormBuilderServiceProvider::class,
    Modules\Crud\CrudServiceProvider::class,
];

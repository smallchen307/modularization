<?php

namespace Modules\AuditLog;

use App\Core\EventBus;
use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\AuditLog\Listeners\GenericEventListener;

class AuditLogServiceProvider extends ServiceProvider
{
    /** Events to subscribe (must NOT include any audit.* to avoid loops). */
    private const SUBSCRIBED_EVENTS = [
        'resource.created',
        'resource.updated',
        'resource.deleted',
        'resource.status_changed',
        'role.created',
        'role.updated',
        'role.deleted',
        'user.role_assigned',
        'user.role_revoked',
        'user.registered',
        'user.logged_in',
        'user.password_reset',
        'user.anonymized',
        'user.profile_updated',
        'user.personal_data_exported',
        'order.created',
        'order.paid',
        'order.shipped',
        'order.completed',
        'order.cancelled',
        'order.refunded',
        'booking.created',
        'booking.confirmed',
        'booking.cancelled',
        'booking.completed',
        'booking.no_show',
        'invoice.issued',
        'invoice.voided',
        'invoice.allowance_created',
        'workflow.transitioned',
        'settings.updated',
        'form.created',
        'form.updated',
        'form.deleted',
        'form.submitted',
        'file.uploaded',
        'file.deleted',
    ];

    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-audit-log')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        // Subscribe to all domain events — listener only writes DB, never emits (Ch.34.1.4).
        foreach (self::SUBSCRIBED_EVENTS as $event) {
            EventBus::listen($event, function ($envelope) {
                app(GenericEventListener::class)($envelope);
            });
        }
    }
}

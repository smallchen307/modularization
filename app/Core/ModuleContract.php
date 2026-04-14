<?php

namespace App\Core;

/**
 * Every assemblable module MUST implement this contract.
 * Mirrors module.json metadata (spec Ch.28.3 + Ch.28.5).
 *
 * Modules can either implement methods directly or return data loaded from
 * their module.json via ModuleRegistry::fromJson().
 */
interface ModuleContract
{
    public function code(): string;

    public function version(): string;

    public function requiresCoreVersion(): string;

    /** @return array<int, string> hard dependencies */
    public function dependencies(): array;

    /** @return array<int, string> optional module codes (used if present) */
    public function optionalDependencies(): array;

    /** @return array<int, string> module codes that must NOT co-exist */
    public function conflicts(): array;

    /** @return array<int, string> event names this module emits */
    public function emits(): array;

    /**
     * Listener map: event name => list of events this module may emit in response.
     * Used for event DAG cycle detection (Ch.34.1).
     *
     * @return array<string, array<int, string>>
     */
    public function listens(): array;

    /**
     * Permissions in `resource:action` format.
     * Write actions (create/update/delete/manage) must be unique across modules;
     * read actions (view/export/list) may be shared.
     *
     * @return array<int, string>
     */
    public function permissions(): array;

    /** @return array<int, array{method:string, path:string}> */
    public function routes(): array;

    /** @return array<int, string> absolute paths to migration files */
    public function migrations(): array;

    /**
     * Navigation items (admin sidebar + member portal).
     *
     * @return array<int, array{scope:string, label:string, path:string, permission?:string}>
     */
    public function navigation(): array;

    /**
     * True if this module is log-only (listens but never emits).
     * Ch.34.1 enforces this for audit-log and message-log.
     */
    public function isLogOnly(): bool;

    public function boot(): void;
}

<?php

namespace App\Core;

/**
 * Every assemblable module MUST implement this contract.
 * See spec/full-spec.md Ch.28.4 ModuleRegistration interface.
 */
interface ModuleContract
{
    public function code(): string;

    public function version(): string;

    /** @return array<int, string> module codes this depends on */
    public function dependencies(): array;

    /** @return array<int, string> event names this module emits */
    public function emits(): array;

    /** @return array<int, string> event names this module listens to */
    public function listens(): array;

    /** @return array<int, string> RBAC permissions in `resource:action` format (Ch.25) */
    public function permissions(): array;

    public function register(ModuleRegistry $registry): void;

    public function boot(): void;
}

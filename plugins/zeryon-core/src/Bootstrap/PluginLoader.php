<?php

declare(strict_types=1);

namespace Zeryon\Core\Bootstrap;

use Zeryon\Core\Container\ZeryonContainer;
use Zeryon\Core\Config\ZeryonConfig;

/**
 * ZERYON plugin loader and bootstrapper
 */
class PluginLoader
{
    /**
     * Register the plugin loader
     */
    public static function register(): void
    {
        add_action('plugins_loaded', [self::class, 'boot'], 5);
    }

    /**
     * Bootstrap the ZERYON system
     */
    public static function boot(): void
    {
        $container = new ZeryonContainer();

        // Register core singletons
        $container->singleton(
            ZeryonConfig::class,
            static fn() => new ZeryonConfig()
        );

        // Store in global for access
        $GLOBALS['zeryon_container'] = $container;

        // Fire the loaded action for other plugins
        do_action('zeryon_loaded', $container);
    }

    /**
     * Get the global ZERYON container
     *
     * @return ZeryonContainer|null
     */
    public static function getContainer(): ?ZeryonContainer
    {
        return $GLOBALS['zeryon_container'] ?? null;
    }
}

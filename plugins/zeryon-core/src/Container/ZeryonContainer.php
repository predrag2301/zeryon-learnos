<?php

declare(strict_types=1);

namespace Zeryon\Core\Container;

use Psr\Container\ContainerInterface;

/**
 * Simple PSR-11 compatible DI container for ZERYON
 */
class ZeryonContainer implements ContainerInterface
{
    /**
     * @var array<string, callable>
     */
    private array $bindings = [];

    /**
     * @var array<string, mixed>
     */
    private array $singletons = [];

    /**
     * Register a binding in the container
     *
     * @param string $abstract The interface/class name to bind
     * @param callable $factory The factory callable to create instances
     */
    public function bind(string $abstract, callable $factory): void
    {
        $this->bindings[$abstract] = $factory;
    }

    /**
     * Register a singleton binding (same instance every time)
     *
     * @param string $abstract The interface/class name to bind
     * @param callable $factory The factory callable to create the instance
     */
    public function singleton(string $abstract, callable $factory): void
    {
        if (!isset($this->singletons[$abstract])) {
            $this->singletons[$abstract] = $factory($this);
        }
    }

    /**
     * Resolve an instance from the container
     *
     * @param string $abstract The interface/class name to resolve
     * @return mixed The resolved instance
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws \Psr\Container\ContainerExceptionInterface
     */
    public function get(string $abstract): mixed
    {
        return $this->make($abstract);
    }

    /**
     * Create an instance from the container
     *
     * @param string $abstract The interface/class name to resolve
     * @return mixed The resolved instance
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws \Psr\Container\ContainerExceptionInterface
     */
    public function make(string $abstract): mixed
    {
        // Check if it's a singleton that was already resolved
        if (isset($this->singletons[$abstract])) {
            return $this->singletons[$abstract];
        }

        // Check if there's a binding for this abstract
        if (isset($this->bindings[$abstract])) {
            return $this->bindings[$abstract]($this);
        }

        // Try to auto-wire the class if it exists
        if (class_exists($abstract)) {
            return new $abstract();
        }

        throw new ContainerException("Container cannot resolve abstract: $abstract");
    }

    /**
     * Check if a binding exists in the container
     *
     * @param string $abstract The interface/class name to check
     */
    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract])
            || isset($this->singletons[$abstract])
            || class_exists($abstract);
    }
}

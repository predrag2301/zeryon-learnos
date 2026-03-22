<?php

declare(strict_types=1);

namespace Zeryon\Core\Contracts;

/**
 * Generic repository interface
 */
interface RepositoryInterface
{
    /**
     * Find an entity by ID
     *
     * @param string $id The entity ID
     * @return object|null The entity or null if not found
     */
    public function findById(string $id): ?object;

    /**
     * Save an entity
     *
     * @param object $entity The entity to save
     */
    public function save(object $entity): void;
}

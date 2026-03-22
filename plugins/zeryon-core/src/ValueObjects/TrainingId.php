<?php

declare(strict_types=1);

namespace Zeryon\Core\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable TrainingId value object
 */
final class TrainingId
{
    private readonly string $value;

    /**
     * Private constructor - use static factories instead
     *
     * @param string $value The training ID string
     */
    private function __construct(string $value)
    {
        $this->value = $value;
    }

    /**
     * Create TrainingId from string
     *
     * @param string $id The training ID
     * @return self
     * @throws InvalidArgumentException If ID is invalid
     */
    public static function fromString(string $id): self
    {
        if (empty(trim($id))) {
            throw new InvalidArgumentException('Training ID cannot be empty');
        }

        return new self($id);
    }

    /**
     * Get the training ID value
     *
     * @return string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Convert to string
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Check if equal to another TrainingId
     *
     * @param TrainingId $other
     * @return bool
     */
    public function equals(TrainingId $other): bool
    {
        return $this->value === $other->value;
    }
}

<?php

declare(strict_types=1);

namespace Zeryon\Core\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable UserId value object
 */
final class UserId
{
    private readonly string $value;

    /**
     * Private constructor - use static factories instead
     *
     * @param string $value The UUID string
     */
    private function __construct(string $value)
    {
        $this->value = $value;
    }

    /**
     * Create UserId from UUID string
     *
     * @param string $uuid The UUID v4 string
     * @return self
     * @throws InvalidArgumentException If UUID is invalid
     */
    public static function fromUuid(string $uuid): self
    {
        if (!self::isValidUuid($uuid)) {
            throw new InvalidArgumentException("Invalid UUID v4 format: $uuid");
        }

        return new self($uuid);
    }

    /**
     * Get the UUID value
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
     * Check if equal to another UserId
     *
     * @param UserId $other
     * @return bool
     */
    public function equals(UserId $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Validate UUID v4 format
     *
     * @param string $uuid
     * @return bool
     */
    private static function isValidUuid(string $uuid): bool
    {
        $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
        return (bool) preg_match($pattern, $uuid);
    }
}

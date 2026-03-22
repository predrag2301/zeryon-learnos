<?php

declare(strict_types=1);

namespace Zeryon\Core\ValueObjects;

use InvalidArgumentException;

/**
 * Immutable Period value object
 */
final class Period
{
    private readonly int $startTimestamp;
    private readonly int $endTimestamp;
    private readonly int $lagDays;

    /**
     * Private constructor - use static factory instead
     *
     * @param int $start Start timestamp (UNIX)
     * @param int $end End timestamp (UNIX)
     * @param int $lagDays Number of days to add as lag (default 30)
     */
    private function __construct(int $start, int $end, int $lagDays = 30)
    {
        $this->startTimestamp = $start;
        $this->endTimestamp = $end;
        $this->lagDays = $lagDays;
    }

    /**
     * Create a Period from timestamps
     *
     * @param int $start Start timestamp (UNIX)
     * @param int $end End timestamp (UNIX)
     * @param int $lagDays Number of lag days (default 30)
     * @return self
     * @throws InvalidArgumentException If validation fails
     */
    public static function create(int $start, int $end, int $lagDays = 30): self
    {
        if ($start >= $end) {
            throw new InvalidArgumentException('Period start must be before end');
        }

        if ($lagDays < 0) {
            throw new InvalidArgumentException('Lag days cannot be negative');
        }

        return new self($start, $end, $lagDays);
    }

    /**
     * Get the period start timestamp
     *
     * @return int
     */
    public function getStart(): int
    {
        return $this->startTimestamp;
    }

    /**
     * Get the period end timestamp
     *
     * @return int
     */
    public function getEnd(): int
    {
        return $this->endTimestamp;
    }

    /**
     * Get the lag days
     *
     * @return int
     */
    public function getLagDays(): int
    {
        return $this->lagDays;
    }

    /**
     * Get the end timestamp adjusted for post-lag (end + lag_days)
     *
     * @return int
     */
    public function getPostLagEnd(): int
    {
        return $this->endTimestamp + ($this->lagDays * 86400);
    }

    /**
     * Get period duration in seconds
     *
     * @return int
     */
    public function getDurationSeconds(): int
    {
        return $this->endTimestamp - $this->startTimestamp;
    }

    /**
     * Get period duration in days (rounded)
     *
     * @return int
     */
    public function getDurationDays(): int
    {
        return (int) round($this->getDurationSeconds() / 86400);
    }
}

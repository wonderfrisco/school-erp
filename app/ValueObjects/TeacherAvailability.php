<?php

namespace App\ValueObjects;

use App\Models\User;

/**
 * Encapsulates a teacher's unavailability schedule.
 *
 * Raw format stored in users.teacher_availability (JSON):
 * {"unavailable": [{"day": "monday", "period_id": 3}, {"day": "friday", "period_id": null}]}
 *
 * A null period_id means the teacher is unavailable all day.
 */
final class TeacherAvailability
{
    /** @var array<int, array{day: string, period_id: int|null}> */
    private array $unavailable;

    private function __construct(array $unavailable)
    {
        $this->unavailable = $unavailable;
    }

    public static function fromUser(User $user): self
    {
        return self::fromRaw($user->teacher_availability);
    }

    public static function fromRaw(mixed $raw): self
    {
        if (!$raw) return new self([]);

        $parsed = is_string($raw) ? json_decode($raw, true) : (array) $raw;

        return new self($parsed['unavailable'] ?? []);
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Returns true if the teacher is unavailable for the given day and period.
     * A null period_id on an unavailability record means the whole day is blocked.
     */
    public function isUnavailable(string $day, int $periodId): bool
    {
        foreach ($this->unavailable as $rule) {
            if ($rule['day'] !== $day) continue;
            if ($rule['period_id'] === null || (int) $rule['period_id'] === $periodId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns true if the teacher is blocked for an entire day (any all-day rule).
     */
    public function isBlockedAllDay(string $day): bool
    {
        foreach ($this->unavailable as $rule) {
            if ($rule['day'] === $day && $rule['period_id'] === null) return true;
        }
        return false;
    }

    public function countBlockedSlots(): int
    {
        return count($this->unavailable);
    }

    public function isEmpty(): bool
    {
        return empty($this->unavailable);
    }

    public function toArray(): array
    {
        return ['unavailable' => $this->unavailable];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }
}

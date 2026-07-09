<?php

namespace App\Enum;

/**
 * Grant pipeline (spec 5K). Identified -> InDiscussion -> Drafting ->
 * Submitted -> Approved/Rejected; Approved -> Active <-> ReportingDue -> Closed.
 */
enum GrantStatus: int
{
    use BaseEnum;

    case Identified = 1;
    case InDiscussion = 2;
    case Drafting = 3;
    case Submitted = 4;
    case Approved = 5;
    case Rejected = 6;
    case Active = 7;
    case ReportingDue = 8;
    case Closed = 9;

    public function color(): string
    {
        return match ($this) {
            self::Identified => 'gray',
            self::InDiscussion => 'cyan',
            self::Drafting => 'blue',
            self::Submitted => 'indigo',
            self::Approved => 'emerald',
            self::Rejected => 'red',
            self::Active => 'teal',
            self::ReportingDue => 'amber',
            self::Closed => 'slate',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Identified => [self::InDiscussion, self::Drafting, self::Closed],
            self::InDiscussion => [self::Drafting, self::Closed],
            self::Drafting => [self::Submitted, self::Closed],
            self::Submitted => [self::Approved, self::Rejected],
            self::Approved => [self::Active],
            self::Rejected => [self::Closed],
            self::Active => [self::ReportingDue, self::Closed],
            self::ReportingDue => [self::Active, self::Closed],
            self::Closed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Rejected, self::Closed], true);
    }
}

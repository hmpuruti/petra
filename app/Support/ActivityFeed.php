<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Presents a record's own audit trail for its Show page. Reads the Spatie
 * activitylog subject morph and shapes each entry for the ActivityLog.vue
 * timeline: actor, event/description, a field-level old→new diff (with
 * sensitive keys stripped), and a timestamp.
 *
 * Pass ?activity=all on the request to widen the window from the default
 * preview to the full recent history.
 */
class ActivityFeed
{
    /** Keys whose values are never surfaced in a change diff. */
    protected const SENSITIVE = ['password', 'remember_token', 'two_factor', 'secret', 'token'];

    /**
     * @return array{entries: array<int, array<string, mixed>>, total: int}
     */
    public static function for(Model $subject, int $limit = 15): array
    {
        // Widen to the full recent window when the Show page requests it.
        if (request()->query('activity') === 'all') {
            $limit = 200;
        }

        $query = Activity::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->with('causer')
            // id is monotonic, so it is a stable latest-first order even when
            // several entries share the same second-precision timestamp.
            ->latest('id');

        $total = (clone $query)->count();

        $entries = $query->limit($limit)->get()
            ->map(fn (Activity $activity) => self::present($activity))
            ->all();

        return [
            'entries' => $entries,
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function present(Activity $activity): array
    {
        $causer = $activity->causer;

        return [
            'id' => $activity->id,
            'event' => $activity->event ?? $activity->description,
            'description' => $activity->description,
            'causer' => $causer?->name ?? 'System',
            'changes' => self::changes($activity),
            'logged_at' => $activity->created_at?->toIso8601String(),
        ];
    }

    /**
     * Build the {field, old, new} diff from properties.attributes/properties.old,
     * dropping sensitive keys and any key that did not actually change.
     *
     * @return array<int, array{field: string, old: mixed, new: mixed}>
     */
    protected static function changes(Activity $activity): array
    {
        $properties = $activity->properties ?? collect();
        $attributes = (array) ($properties['attributes'] ?? []);
        $old = (array) ($properties['old'] ?? []);

        $changes = [];

        foreach ($attributes as $field => $new) {
            if (self::isSensitive($field)) {
                continue;
            }

            $previous = $old[$field] ?? null;

            // Skip untouched keys — only surface genuine changes.
            if ($previous === $new) {
                continue;
            }

            $changes[] = [
                'field' => $field,
                'old' => $previous,
                'new' => $new,
            ];
        }

        return $changes;
    }

    protected static function isSensitive(string $field): bool
    {
        $field = strtolower($field);

        foreach (self::SENSITIVE as $needle) {
            if (str_contains($field, $needle)) {
                return true;
            }
        }

        return false;
    }
}

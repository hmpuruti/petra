<?php

namespace App\Services;

use App\Models\Donor;
use App\Support\DonorName;
use Illuminate\Support\Collection;

/**
 * Detects donors that may already exist, by phone, email and name similarity.
 * Used both when creating a donor (warn before save) and on a standing
 * "possible duplicates" review screen.
 */
class DuplicateDetector
{
    /**
     * Confidence weights (0–100).
     */
    protected const PHONE = 95;

    protected const EMAIL = 90;

    protected const NAME_STRONG = 75;

    protected const NAME_WEAK = 55;

    protected const NAME_THRESHOLD = 82; // percentage similarity to consider a name match

    /**
     * Candidate duplicates for a given set of details.
     *
     * @return Collection<int, array{donor: Donor, confidence: int, reasons: array<int, string>}>
     */
    public function candidatesFor(?string $name, ?string $phone, ?string $email, ?int $excludeId = null): Collection
    {
        $phone = $this->normalisePhone($phone);
        $email = $email ? strtolower(trim($email)) : null;

        $query = Donor::query()->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId));

        // Pull a bounded working set: exact phone/email hits plus name candidates.
        $matches = [];

        if ($phone) {
            foreach ((clone $query)->get() as $donor) {
                if ($this->normalisePhone($donor->primary_phone) === $phone) {
                    $this->record($matches, $donor, self::PHONE, __('donors.duplicates.match_phone'));
                }
            }
        }

        if ($email) {
            foreach ((clone $query)->whereRaw('LOWER(email) = ?', [$email])->get() as $donor) {
                $this->record($matches, $donor, self::EMAIL, __('donors.duplicates.match_email'));
            }
        }

        if ($name && strlen(trim($name)) >= 3) {
            foreach ((clone $query)->get() as $donor) {
                $score = $this->nameSimilarity($name, $donor->name);
                if ($score >= self::NAME_THRESHOLD) {
                    $confidence = $score >= 92 ? self::NAME_STRONG : self::NAME_WEAK;
                    $this->record($matches, $donor, $confidence, __('donors.duplicates.match_name'));
                }
            }
        }

        return collect($matches)
            ->sortByDesc('confidence')
            ->values();
    }

    /**
     * Likely duplicates for the manual "New Donor" form: donors whose name
     * matches after normalisation, whose phone matches on the last 9 digits,
     * or whose bank account matches exactly. This is a deterministic soft
     * warning — staff can still create the donor consciously. Never merges or
     * modifies existing donors.
     *
     * @return Collection<int, array{donor: Donor, reasons: array<int, string>}>
     */
    public function likelyDuplicatesFor(?string $name, ?string $phone, ?string $bankAccount = null, ?int $excludeId = null): Collection
    {
        $normalizedName = $name !== null && trim($name) !== '' ? DonorName::normalize($name) : null;
        $normalizedPhone = DonorName::normalizePhone($phone);
        $bankAccount = filled($bankAccount) ? trim($bankAccount) : null;

        if ($normalizedName === null && $normalizedPhone === null && $bankAccount === null) {
            return collect();
        }

        $matches = [];

        foreach (Donor::query()->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))->get() as $donor) {
            if ($normalizedName !== null && DonorName::normalize($donor->name) === $normalizedName) {
                $this->record($matches, $donor, self::NAME_STRONG, __('donors.duplicates.match_name'));
            }

            if ($normalizedPhone !== null && DonorName::normalizePhone($donor->primary_phone) === $normalizedPhone) {
                $this->record($matches, $donor, self::PHONE, __('donors.duplicates.match_phone'));
            }

            if ($bankAccount !== null && filled($donor->bank_account) && trim($donor->bank_account) === $bankAccount) {
                $this->record($matches, $donor, self::PHONE, __('donors.duplicates.match_bank_account'));
            }
        }

        return collect($matches)
            ->map(fn ($m) => ['donor' => $m['donor'], 'reasons' => $m['reasons']])
            ->values();
    }

    /**
     * Standing list of likely-duplicate pairs across all donors (phone/email).
     *
     * @return Collection<int, array{a: Donor, b: Donor, confidence: int, reasons: array<int, string>}>
     */
    public function duplicatePairs(int $limit = 100): Collection
    {
        $pairs = collect();
        $seen = [];

        $group = function (Collection $donors, string $key, int $confidence, string $reason) use (&$pairs, &$seen) {
            $donors
                ->filter(fn (Donor $d) => filled($d->{$key}))
                ->groupBy(fn (Donor $d) => $key === 'primary_phone'
                    ? $this->normalisePhone($d->{$key})
                    : strtolower(trim($d->{$key})))
                ->filter(fn (Collection $g) => $g->count() > 1)
                ->each(function (Collection $g) use (&$pairs, &$seen, $confidence, $reason) {
                    $list = $g->values();
                    for ($i = 0; $i < $list->count(); $i++) {
                        for ($j = $i + 1; $j < $list->count(); $j++) {
                            $sig = $list[$i]->id.'-'.$list[$j]->id;
                            if (isset($seen[$sig])) {
                                continue;
                            }
                            $seen[$sig] = true;
                            $pairs->push([
                                'a' => $list[$i],
                                'b' => $list[$j],
                                'confidence' => $confidence,
                                'reasons' => [$reason],
                            ]);
                        }
                    }
                });
        };

        $donors = Donor::query()->get();
        $group($donors, 'primary_phone', self::PHONE, __('donors.duplicates.match_phone'));
        $group($donors, 'email', self::EMAIL, __('donors.duplicates.match_email'));

        return $pairs->sortByDesc('confidence')->take($limit)->values();
    }

    protected function record(array &$matches, Donor $donor, int $confidence, string $reason): void
    {
        $id = $donor->id;

        if (! isset($matches[$id])) {
            $matches[$id] = ['donor' => $donor, 'confidence' => 0, 'reasons' => []];
        }

        $matches[$id]['confidence'] = max($matches[$id]['confidence'], $confidence);
        $matches[$id]['reasons'][] = $reason;
        $matches[$id]['reasons'] = array_values(array_unique($matches[$id]['reasons']));
    }

    protected function normalisePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        // Normalise common Tanzanian formats to the last 9 significant digits.
        return $digits ? substr($digits, -9) : null;
    }

    protected function nameSimilarity(string $a, string $b): float
    {
        $a = strtolower(trim($a));
        $b = strtolower(trim($b));

        if ($a === '' || $b === '') {
            return 0;
        }

        similar_text($a, $b, $percent);

        return round($percent, 1);
    }
}

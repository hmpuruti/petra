<?php

namespace App\Enum;

use Illuminate\Support\Str;

/**
 * Shared helpers for Petra's integer-backed status/type enums.
 *
 * Labels are i18n-first: label() resolves a translation key derived from the
 * enum + case name (e.g. App\Enum\DonorStatus::Active -> enums.donor_status.active),
 * so every enum label routes through lang/en/enums.php and Swahili can be added
 * later with no code change.
 */
trait BaseEnum
{
    public function toHtml(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->name)));
    }

    /**
     * Translation key for this case, e.g. "enums.donor_status.new_lead".
     */
    public function labelKey(): string
    {
        return 'enums.'.Str::snake(class_basename(static::class)).'.'.Str::snake($this->name);
    }

    /**
     * Localised label. Falls back to a humanised name when the key is missing.
     */
    public function label(): string
    {
        $key = $this->labelKey();
        $translated = __($key);

        return $translated === $key ? $this->toHtml() : $translated;
    }

    /**
     * Option list for selects — value + localised label + snake key.
     *
     * @return array<int, array{value: int, label: string, key: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'key' => Str::snake($case->name),
        ], self::cases());
    }

    /**
     * @return array<int, array{id: int, name: string, name_key: string}>
     */
    public static function list(): array
    {
        return array_map(fn (self $case) => [
            'id' => $case->value,
            'name' => $case->label(),
            'name_key' => Str::snake($case->name),
        ], self::cases());
    }

    /**
     * @return array<int, int>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_map(fn (self $case) => $case->name, self::cases());
    }

    public static function fromName(string $name): self
    {
        foreach (self::cases() as $case) {
            if ($name === $case->name) {
                return $case;
            }
        }

        throw new \ValueError("$name is not a valid name for enum ".self::class);
    }

    public static function tryFromName(string $name): ?self
    {
        try {
            return self::fromName($name);
        } catch (\ValueError) {
            return null;
        }
    }
}

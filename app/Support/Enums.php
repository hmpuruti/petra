<?php

namespace App\Support;

/**
 * Presents an integer-backed enum for the front-end as a small object carrying
 * its value, name, localised label and colour — so Vue never sees a bare int.
 */
class Enums
{
    public static function present(?object $enum): ?array
    {
        if ($enum === null) {
            return null;
        }

        return [
            'value' => $enum->value,
            'name' => $enum->name,
            'label' => method_exists($enum, 'label') ? $enum->label() : $enum->name,
            'color' => method_exists($enum, 'color') ? $enum->color() : null,
        ];
    }

    /**
     * Present an enum class's full option list (value + label + colour).
     *
     * @param  class-string  $enumClass
     * @return array<int, array<string, mixed>>
     */
    public static function options(string $enumClass): array
    {
        return array_map(fn ($case) => self::present($case), $enumClass::cases());
    }
}

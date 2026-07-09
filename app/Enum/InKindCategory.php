<?php

namespace App\Enum;

enum InKindCategory: int
{
    use BaseEnum;

    case BuildingMaterials = 1;
    case Food = 2;
    case Beds = 3;
    case Medical = 4;
    case Furniture = 5;
    case Clothing = 6;
    case FarmInputs = 7;
    case Poultry = 8;
    case Services = 9;
    case VolunteerLabor = 10;
    case Vehicles = 11;
    case Office = 12;

    public function color(): string
    {
        return match ($this) {
            self::BuildingMaterials => 'amber',
            self::Food => 'orange',
            self::Beds => 'blue',
            self::Medical => 'red',
            self::Furniture => 'teal',
            self::Clothing => 'pink',
            self::FarmInputs => 'emerald',
            self::Poultry => 'green',
            self::Services => 'violet',
            self::VolunteerLabor => 'indigo',
            self::Vehicles => 'slate',
            self::Office => 'cyan',
        };
    }
}

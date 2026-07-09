<?php

namespace App\Enum;

use Illuminate\Support\Str;

trait BaseEnum
{
  public function toHtml(): string
  {
    $name = $this->name;
    return ucwords(strtolower(str_replace('_', ' ', $name)));
  }

  public static function list(): array
  {
    $list = [];
    foreach (self::cases() as $case) {
      $list[] = [
        'id' => $case->value,
        'name' => $case->toHtml(),
        'name_key' => strtolower($case->name),
      ];
    }
    return $list;
  }

  public static function values(): array
  {
    $list = [];
    foreach (self::cases() as $case) {
      $list[] = $case->value;
    }
    return $list;
  }

  public static function names(): array
  {
    $list = [];
    foreach (self::cases() as $case) {
      $list[] = $case->name;
    }
    return $list;
  }

  public static function fromName(string $name): self
  {
    foreach (self::cases() as $status) {
      if( $name === $status->name ){
        return $status;
      }
    }
    throw new \ValueError("$name is not a valid backing value for enum " . self::class );
  }

  public static function tryFromName(string $name): self|null
  {
    try {
      return self::fromName($name);
    } catch (\ValueError $error) {
      return null;
    }
  }
}

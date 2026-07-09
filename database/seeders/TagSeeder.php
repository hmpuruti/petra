<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            ['VIP', 'violet'],
            ['Monthly Giver', 'emerald'],
            ['Construction', 'amber'],
            ['Medical', 'red'],
            ['In-kind', 'teal'],
            ['Volunteer', 'blue'],
            ['Board', 'slate'],
            ['Diaspora', 'cyan'],
        ];

        foreach ($tags as [$name, $color]) {
            Tag::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'color' => $color],
            );
        }
    }
}

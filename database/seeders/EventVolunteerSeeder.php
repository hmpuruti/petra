<?php

namespace Database\Seeders;

use App\Enum\EventStatus;
use App\Enum\GuestStatus;
use App\Models\Campaign;
use App\Models\Event;
use App\Models\User;
use App\Models\Volunteer;
use App\Services\ReferenceGenerator;
use Illuminate\Database\Seeder;

/**
 * Additive events + volunteers demo: an upcoming published fundraising dinner
 * with guests/expenses/volunteers, and a small volunteer roster.
 */
class EventVolunteerSeeder extends Seeder
{
    public function run(): void
    {
        if (Event::count() > 0 || Volunteer::count() > 0) {
            return;
        }

        $admin = User::where('email', 'admin@petraelderlycentre.or.tz')->first() ?? User::first();
        $fundraising = User::where('email', 'fundraising@petraelderlycentre.or.tz')->first() ?? $admin;
        $campaign = Campaign::where('title', 'like', '%Caretaker%')->first();
        $ref = app(ReferenceGenerator::class);

        $dinner = Event::create([
            'code' => sprintf('PETRA-EV-%04d', $ref->nextNumber('PETRA-EV', null)),
            'name' => 'Caretaker Houses Fundraising Dinner',
            'description' => 'Annual dinner at the centre grounds in support of the caretaker houses project.',
            'status' => EventStatus::Published->value,
            'is_ticketed' => true,
            'ticket_price' => 50_000,
            'event_date' => now()->addWeeks(3)->toDateString(),
            'venue' => 'Petra Elderly Centre grounds',
            'target_amount' => 10_000_000,
            'campaign_id' => $campaign?->id,
            'manager_id' => $fundraising?->id,
            'created_by' => $admin?->id,
        ]);

        foreach ([
            ['Asha Mrema', '255713111222', GuestStatus::Confirmed, 2],
            ['Joseph Kileo', '255754333444', GuestStatus::Confirmed, 1],
            ['Rehema Santos', '255767555666', GuestStatus::Invited, 4],
            ['Daniel Mushi', null, GuestStatus::Declined, 1],
        ] as [$name, $phone, $status, $party]) {
            $dinner->guests()->create([
                'name' => $name,
                'phone' => $phone,
                'status' => $status->value,
                'party_size' => $party,
            ]);
        }

        $dinner->expenses()->create([
            'description' => 'Catering deposit',
            'amount' => 800_000,
            'spent_at' => now()->subDays(3)->toDateString(),
            'created_by' => $fundraising?->id,
        ]);
        $dinner->expenses()->create([
            'description' => 'Tent and chairs hire',
            'amount' => 350_000,
            'spent_at' => now()->subDay()->toDateString(),
            'created_by' => $fundraising?->id,
        ]);

        $volunteers = [
            ['Neema Charles', '255786111000', 'Nursing, first aid', 'Weekends', true],
            ['Baraka John', '255652222111', 'Carpentry', 'Weekday afternoons', false],
            ['Upendo Elias', '255715333222', 'Cooking, hospitality', 'Any day', true],
        ];

        foreach ($volunteers as $i => [$name, $phone, $skills, $availability, $checked]) {
            $v = Volunteer::create([
                'code' => sprintf('PETRA-VL-%04d', $ref->nextNumber('PETRA-VL', null)),
                'name' => $name,
                'phone' => $phone,
                'skills' => $skills,
                'availability' => $availability,
                'background_checked' => $checked,
                'created_by' => $admin?->id,
            ]);

            $v->assignments()->create([
                'event_id' => $dinner->id,
                'role_label' => ['Guest welcome', 'Setup crew', 'Kitchen support'][$i],
                'assigned_date' => $dinner->event_date->toDateString(),
                'hours' => [4, 6, 5][$i],
            ]);
        }
    }
}

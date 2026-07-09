<?php

namespace Database\Seeders;

use App\Enum\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@petra.or.tz'],
            [
                'name' => 'Petra System Admin',
                'phone' => '255700000000',
                'password' => Hash::make('password'),
                'role' => Role::SystemAdmin,
                'is_super_admin' => true,
                'status' => 1,
                'email_verified_at' => now(),
            ],
        );

        $staff = [
            [Role::ExecutiveDirector, 'Executive Director', 'director@petra.or.tz'],
            [Role::FinanceOfficer, 'Finance Officer', 'finance@petra.or.tz'],
            [Role::FundraisingOfficer, 'Fundraising Officer', 'fundraising@petra.or.tz'],
            [Role::DataEntryOfficer, 'Data Entry Officer', 'dataentry@petra.or.tz'],
            [Role::BoardAuditor, 'Board Auditor', 'auditor@petra.or.tz'],
            [Role::ProjectManager, 'Project Manager', 'projects@petra.or.tz'],
        ];

        foreach ($staff as [$role, $name, $email]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => $role,
                    'is_super_admin' => false,
                    'status' => 1,
                    'email_verified_at' => now(),
                ],
            );
        }

        $this->call([
            TagSeeder::class,
            DonorSeeder::class,
            PledgeLedgerSeeder::class,
            CampaignSeeder::class,
            BankImportSeeder::class,
            InKindSeeder::class,
            GrantSeeder::class,
            EventVolunteerSeeder::class,
        ]);
    }
}

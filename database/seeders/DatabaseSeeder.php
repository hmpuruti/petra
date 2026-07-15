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
            ['email' => 'admin@petraelderlycentre.or.tz'],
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
            [Role::ExecutiveDirector, 'Executive Director', 'director@petraelderlycentre.or.tz'],
            [Role::FinanceOfficer, 'Finance Officer', 'finance@petraelderlycentre.or.tz'],
            [Role::FundraisingOfficer, 'Fundraising Officer', 'fundraising@petraelderlycentre.or.tz'],
            [Role::DataEntryOfficer, 'Data Entry Officer', 'dataentry@petraelderlycentre.or.tz'],
            [Role::BoardAuditor, 'Board Auditor', 'auditor@petraelderlycentre.or.tz'],
            [Role::ProjectManager, 'Project Manager', 'projects@petraelderlycentre.or.tz'],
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
            TransparencyDonationSeeder::class,
            BankImportSeeder::class,
            InKindSeeder::class,
            GrantSeeder::class,
            EventVolunteerSeeder::class,
        ]);
    }
}

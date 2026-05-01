<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Team;
use App\Models\OfficeHoliday;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Teams ────────────────────────────────────────────────────────────
        $teamsData = [
            ['name' => 'Development', 'description' => 'Software developers', 'color' => '#6c63ff'],
            ['name' => 'Design',      'description' => 'UI/UX designers',     'color' => '#ec4899'],
            ['name' => 'Sales',       'description' => 'Sales team',          'color' => '#10b981'],
            ['name' => 'HR',          'description' => 'Human resources',     'color' => '#f59e0b'],
            ['name' => 'Marketing',   'description' => 'Marketing team',      'color' => '#3b82f6'],
        ];

        foreach ($teamsData as $t) {
            Team::firstOrCreate(['name' => $t['name']], $t);
        }

        $devTeam = Team::where('name', 'Development')->first();
        $hrTeam  = Team::where('name', 'HR')->first();
        $salTeam = Team::where('name', 'Sales')->first();
        $desTeam = Team::where('name', 'Design')->first();

        // ── Admin ────────────────────────────────────────────────────────────
        User::firstOrCreate(['email' => 'admin@company.com'], [
            'name'        => 'Admin User',
            'password'    => Hash::make('password'),
            'role'        => 'admin',
            'employee_id' => 'EMP-001',
            'team_id'     => $hrTeam?->id,
            'is_active'   => true,
        ]);

        // ── Sample employees ─────────────────────────────────────────────────
        $employees = [
            ['name' => 'Ahmed Ali',    'email' => 'ahmed@company.com',  'team_id' => $devTeam?->id, 'employee_id' => 'EMP-002'],
            ['name' => 'Sara Khan',    'email' => 'sara@company.com',   'team_id' => $devTeam?->id, 'employee_id' => 'EMP-003'],
            ['name' => 'Usman Sheikh', 'email' => 'usman@company.com',  'team_id' => $salTeam?->id, 'employee_id' => 'EMP-004'],
            ['name' => 'Fatima Malik', 'email' => 'fatima@company.com', 'team_id' => $desTeam?->id, 'employee_id' => 'EMP-005'],
        ];

        foreach ($employees as $emp) {
            User::firstOrCreate(['email' => $emp['email']], [
                ...$emp,
                'password'  => Hash::make('password'),
                'role'      => 'employee',
                'is_active' => true,
            ]);
        }

        // ── Holidays ─────────────────────────────────────────────────────────
        $admin = User::where('email', 'admin@company.com')->first();

        $holidays = [
            ['name' => 'Eid ul Fitr',      'date' => Carbon::now()->addDays(10)->toDateString(), 'description' => '3 din ki chhutti', 'is_active' => true],
            ['name' => 'Independence Day', 'date' => '2025-08-14',                               'description' => 'Yaum-e-Azadi',     'is_active' => true],
            ['name' => 'Eid ul Adha',      'date' => Carbon::now()->addDays(75)->toDateString(), 'description' => 'Bakra Eid',        'is_active' => true],
        ];

        foreach ($holidays as $h) {
            OfficeHoliday::firstOrCreate(['date' => $h['date']], [
                ...$h,
                'created_by' => $admin->id,
            ]);
        }

        $this->command->info('');
        $this->command->info('✅ Seeding complete!');
        $this->command->info('   Admin:    admin@company.com  /  password');
        $this->command->info('   Employee: ahmed@company.com  /  password');
        $this->command->info('');
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owners = User::where('role', UserRole::Owner)->get();
        $hrs = User::where('role', UserRole::HR)->get();

        Company::factory(100)
            ->state(fn () => [
                'owner_id' => $owners->random()->id,
                'HR_id' => $hrs->random()->id,
            ])
            ->create();

        // إنشاء 3 شركات غير موثقة
        Company::factory(50)
            ->unverified()
            ->state(fn () => [
                'owner_id' => $owners->random()->id,
                'HR_id' => $hrs->random()->id,
            ])
            ->create();
    }
}

<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\JobPost;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PostmanTestingSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Password123!');

        // 1. المهارات الأساسية
        $laravel = Skill::firstOrCreate(['name' => 'Laravel']);
        $php = Skill::firstOrCreate(['name' => 'PHP']);
        $redis = Skill::firstOrCreate(['name' => 'Redis']);

        // 2. المدير (Admin)
        $admin = User::factory()->admin()->create([
            'name' => 'System Admin',
            'email' => 'admin@foursa.com',
            'password' => $password,
        ]);
        $adminToken = $admin->createToken('postman-admin')->plainTextToken;

        // 3. صاحب الشركة الأولى + HR + شركة موثقة + وظيفة منشورة
        $owner1 = User::factory()->owner()->create([
            'name' => 'Owner One',
            'email' => 'owner1@foursa.com',
            'password' => $password,
        ]);
        $owner1Token = $owner1->createToken('postman-owner1')->plainTextToken;

        $hr1 = User::factory()->HR()->create([
            'name' => 'HR One',
            'email' => 'hr1@foursa.com',
            'password' => $password,
        ]);
        $hr1Token = $hr1->createToken('postman-hr1')->plainTextToken;

        $company1 = Company::factory()->create([
            'name' => 'Damascus Tech Solutions',
            'owner_id' => $owner1->id,
            'HR_id' => $hr1->id,
            'is_verified' => true,
        ]);

        $jobPost1 = JobPost::factory()->published()->create([
            'id' => 1,
            'company_id' => $company1->id,
            'location' => 'Damascus',
            'salary' => 1500,
            'expires_at' => now()->addMonth(),
        ]);
        $jobPost1->skills()->sync([$laravel->id, $php->id, $redis->id]);

        // 4. صاحب الشركة الثانية (Attacker لاختبار 403)
        $owner2 = User::factory()->owner()->create([
            'name' => 'Owner Two (Attacker)',
            'email' => 'owner2@foursa.com',
            'password' => $password,
        ]);
        $owner2Token = $owner2->createToken('postman-owner2')->plainTextToken;

        Company::factory()->unverified()->create([
            'name' => 'Latakia Software House',
            'owner_id' => $owner2->id,
        ]);

        // 5. المرشح الأول + ملف سيرة ذاتية
        $candidate1 = User::factory()->candidate()->create([
            'name' => 'Ahmad Candidate',
            'email' => 'candidate1@foursa.com',
            'password' => $password,
        ]);
        $candidate1->skills()->sync([$laravel->id, $php->id]);
        $candidate1Token = $candidate1->createToken('postman-candidate1')->plainTextToken;

        $cvPath = 'attachments/candidate1_sample_cv.pdf';
        Storage::disk('private_uploads')->put($cvPath, str_repeat('%PDF-1.4 Sample CV Content ', 600));
        $candidate1->attachment()->create(['path' => $cvPath]);

        // 6. المرشح الثاني (لاختبار 403 ورفع الملفات)
        $candidate2 = User::factory()->candidate()->create([
            'name' => 'Sara Candidate',
            'email' => 'candidate2@foursa.com',
            'password' => $password,
        ]);
        $candidate2->skills()->sync([$php->id]);
        $candidate2Token = $candidate2->createToken('postman-candidate2')->plainTextToken;

        // 7. طباعة التوكنات في الـ Terminal لنسخها مباشرة إلى Postman
        $this->command->info('=== Postman Tokens Generated ===');
        $this->command->table(
            ['Variable Name', 'Email', 'Plain Text Token'],
            [
                ['admin_token', $admin->email, $adminToken],
                ['owner1_token', $owner1->email, $owner1Token],
                ['hr1_token', $hr1->email, $hr1Token],
                ['owner2_token', $owner2->email, $owner2Token],
                ['candidate1_token', $candidate1->email, $candidate1Token],
                ['candidate2_token', $candidate2->email, $candidate2Token],
            ]
        );
    }
}

<?php

namespace Tests\Unit;

use App\Services\SkillMatchService;
use PHPUnit\Framework\TestCase;

class SkillMatchServiceTest extends TestCase
{
    private SkillMatchService $service;
    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SkillMatchService();
    }

    public function test_returns_zero_when_skills_are_empty(): void
    {
        $jobWithNoSkills= $this->service->calculateMatchPercentage([], [1, 2, 3]); 
        $candidateWithNoSkills= $this->service->calculateMatchPercentage([1, 2, 3], []);
        $bothEmpty= $this->service->calculateMatchPercentage([], []);

        // وظيفة بدون مهارات (يمنع خطأ DivisionByZeroError)
        $this->assertSame(0.0, $jobWithNoSkills );
        // مرشح بدون مهارات
        $this->assertSame(0.0, $candidateWithNoSkills );
        // كلاهما فارغ
        $this->assertSame(0.0, $bothEmpty );
    }


    public function test_handles_duplicate_skills_correctly(): void
    {
        $candidateSkillsFrequency= $this->service->calculateMatchPercentage([1, 2], [1, 1, 1, 1]);
        $jobSkillsFrequency= $this->service->calculateMatchPercentage([1, 1, 2], [1]);

        // المرشح كرر المهارة (1) أربع مرات؛ يجب أن تُحسب مرة واحدة فقط
        $this->assertSame(50.0, $candidateSkillsFrequency);
        // الوظيفة فيها تكرار للمهارة (1)؛ يجب أن يُزال التكرار قبل الحساب
        $this->assertSame(50.0, $jobSkillsFrequency );
    }

    public function test_handles_invalid_and_mixed_data_types(): void
    {
        $jsonSkills= $this->service->calculateMatchPercentage([1, 2], ['1', '2']);
        $invalidDataType= $this->service->calculateMatchPercentage([null, '', 0, 1], [null, '', 0, 2]);

        // تمرير المعرفات كنصوص من الواجهة الأمامية 
        $this->assertSame(100.0, $jsonSkills );
        // تمرير قيم فارغة أو باطلة داخل المصفوفات (ما لازم تنحسب كمهارات مشتركة)
        $this->assertSame(0.0, $invalidDataType );
    }

    public function test_handles_extra_skills_correctly(): void
    {
        $extraCandidateSkills= $this->service->calculateMatchPercentage([1, 2], [1, 2, 3, 4, 5]);

        // المرشح يمتلك مهارات إضافية كثيرة النسبة يجب انو ما تتعدى 100%
        $this->assertSame(100.0, $extraCandidateSkills );
    }
}

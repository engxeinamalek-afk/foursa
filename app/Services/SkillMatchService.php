<?php

namespace App\Services;

class SkillMatchService
{
    public function calculateMatchPercentage(array $jobSkillIds, array $candidateSkillIds): float
    {
        if (empty($jobSkillIds)) {
            return 0.0;
        }

        $uniqueJobSkills = $this->sanitizeSkillIds($jobSkillIds);
        $uniqueCandidateSkills = $this->sanitizeSkillIds($candidateSkillIds);

        // استخراج المعرفات المشتركة
        $matchedSkills = array_intersect($uniqueJobSkills, $uniqueCandidateSkills);

        // حساب النسبة وتقريبها
        $percentage = (count($matchedSkills) / count($uniqueJobSkills)) * 100;

        return round($percentage, 2);
    }

    private function sanitizeSkillIds(array $skillIds): array
    {
        // تحويل القيم البسيطة (أرقام أو نصوص) إلى أرقام صحيحة، وتصفير أي مصفوفة متداخلة أو كائن
        $integers = array_map(
            fn($id) => is_scalar($id) ? (int) $id : 0,
            $skillIds
        );

        // الإبقاء على الأرقام الموجبة فقط (أكبر من 0) وحذف الباقي (null, '', 0, -1)
        $validIds = array_filter($integers, fn($id) => $id > 0);

        // إزالة التكرار
        return array_unique($validIds);
    }
}

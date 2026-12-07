<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FileCheck\FileInspectorInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

class UploadFilesTest extends TestCase
{
    use RefreshDatabase;

    private string $endpoint = '/api/V1/candidate/attachments';
    private User $candidate;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_uploads');
        $this->candidate = User::factory()->candidate()->create();
    }


    // انشاء ملف سليم
    private function createValidPdf(string $filename = 'resume.pdf'): UploadedFile
    {
        $content = "%PDF-1.4\n" . str_repeat('A', 15 * 1024) . "\n%%EOF";

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    /**
     * 1. حالة الملف السليم: تمر المحاكاة بنجاح ويتم تخزين الملف
     */
    public function test_clean_file_passes_inspection_and_is_stored(): void
    {
        $this->mock(FileInspectorInterface::class, function (MockInterface $mock) {
            $mock->shouldReceive('inspect')
                ->once()
                ->andReturn(true);
        });

        $validPdf = $this->createValidPdf('clean_cv.pdf');

        $this->actingAs($this->candidate)
            ->postJson($this->endpoint, [
                'attachment' => $validPdf,
            ])
            ->assertCreated();

        $expectedPath = 'attachments/' . $validPdf->hashName();

        Storage::disk('private_uploads')->assertExists($expectedPath);
        $this->assertDatabaseHas('attachments', [
            'attachable_type' => 'candidate',
            'attachable_id'   => $this->candidate->id,
            'path'            => $expectedPath,
        ]);
    }

    /**
     * 2. حالة الملف المصاب: تفشل المحاكاة ويرفض النظام الملف بـ 422
     */
    public function test_infected_file_fails_inspection_and_returns_422(): void
    {
        $this->mock(FileInspectorInterface::class, function (MockInterface $mock) {
            $mock->shouldReceive('inspect')
                ->once()
                ->andReturn(false);
        });

        // عادي انشاء ملف سليم لانو عم نختبر رد فعل النظام وليس ذكاء الفاحص
        $infectedPdf = $this->createValidPdf('infected_cv.pdf');

        $this->actingAs($this->candidate)
            ->postJson($this->endpoint, [
                'attachment' => $infectedPdf,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attachment']);

        $this->assertDatabaseCount('attachments', 0);
        $this->assertEmpty(Storage::disk('private_uploads')->allFiles());
    }

    /**
     * 4. رفض ملف PDF يتجاوز الحد الأقصى للحجم (2MB)
     */
    public function test_it_rejects_a_pdf_file_exceeding_maximum_size(): void
    {
        $bigPdf = UploadedFile::fake()->create('big_resume.pdf', 3000, 'application/pdf');

        $this->actingAs($this->candidate)
            ->postJson($this->endpoint, [
                'attachment' => $bigPdf,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'attachment' => "The attachment field must be between 10 and 2000 kilobytes.",
            ]);

        $this->assertDatabaseCount('attachments', 0);
        $this->assertEmpty(Storage::disk('private_uploads')->allFiles());
    }
}

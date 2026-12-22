<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const PDF_BYTES = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function upload(Employee $employee, string $name = 'national-card.pdf', ?string $content = null): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content ?? self::PDF_BYTES);
    }

    public function test_owner_can_upload_a_private_document_and_download_it(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'title' => 'کارت ملی',
            'file' => $this->upload($employee),
        ]);

        $response->assertSessionDoesntHaveErrors()->assertRedirect("/employees/{$employee->id}");

        $document = Document::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($company->id, $document->company_id);
        $this->assertSame($employee->id, $employee->id);
        $this->assertSame($employee->id, $document->employee_id);
        $this->assertSame($owner->id, $document->uploaded_by);
        $this->assertSame('id_card', $document->type);
        $this->assertSame('کارت ملی', $document->title);
        $this->assertSame('national-card.pdf', $document->original_name);
        $this->assertSame('application/pdf', $document->mime_type);
        $this->assertSame(strlen(self::PDF_BYTES), $document->size_bytes);
        $this->assertSame(hash('sha256', self::PDF_BYTES), $document->file_hash);
        $this->assertStringStartsWith("employee-documents/{$company->id}/", $document->path);
        $this->assertStringNotContainsString('..', $document->path);
        $this->assertStringNotContainsString('national-card', $document->path);

        Storage::disk('local')->assertExists($document->path);
        $stored = Storage::disk('local')->get($document->path);
        $this->assertNotSame(self::PDF_BYTES, $stored);
        $this->assertSame(self::PDF_BYTES, Crypt::decryptString($stored));
        $this->assertSame([], Storage::disk('public')->allFiles());

        $show = $this->actingAs($owner)->get("/employees/{$employee->id}");
        $show->assertOk()
            ->assertSee('مدارک')
            ->assertSee('کارت ملی')
            ->assertSee('national-card.pdf')
            ->assertDontSee($document->path);

        $log = DB::table('audit_logs')->where('action', 'document.uploaded')->where('entity_id', $document->id)->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString($document->path, (string) $log->after_json);

        $download = $this->actingAs($owner)->get("/employees/{$employee->id}/documents/{$document->id}/download");
        $download->assertOk();
        $download->assertDownload();
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $path = $download->baseResponse->getFile()->getPathname();
        $this->assertSame(self::PDF_BYTES, file_get_contents($path));
    }

    public function test_png_content_is_detected_and_stored_with_safe_extension(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'other',
            'file' => UploadedFile::fake()->createWithContent('scan.php', $png),
        ])->assertSessionDoesntHaveErrors();

        $document = Document::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('image/png', $document->mime_type);
        $this->assertStringEndsWith('.png', $document->path);
        $stored = Storage::disk('local')->get($document->path);
        $this->assertNotSame($png, $stored);
        $this->assertSame($png, Crypt::decryptString($stored));
    }

    public function test_invalid_document_type_and_missing_file_are_rejected(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'passport',
            'title' => 'مدرک',
        ])->assertSessionHasErrors(['type', 'file']);

        $message = session('errors')->first('type');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $message);

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_disallowed_type_and_spoofed_pdf_are_rejected_with_persian_message(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employee, 'shell.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('file');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first('file'));

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employee, 'fake.pdf', '<html><body>not a pdf</body></html>'),
        ])->assertSessionHasErrors('file');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first('file'));

        $this->assertDatabaseCount('documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_oversized_document_is_rejected(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_accountant_can_download_but_cannot_upload_documents(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employee),
        ])->assertSessionDoesntHaveErrors();
        $document = Document::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($accountant)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employee),
        ])->assertForbidden();

        $this->actingAs($accountant)->get("/employees/{$employee->id}")->assertOk()->assertSee('کارت ملی');
        $this->actingAs($accountant)
            ->get("/employees/{$employee->id}/documents/{$document->id}/download")
            ->assertOk();
    }

    public function test_hr_can_upload_documents_in_their_company(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)->post("/employees/{$employee->id}/documents", [
            'type' => 'education',
            'file' => $this->upload($employee),
        ])->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('documents', [
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'uploaded_by' => $hr->id,
        ]);
    }

    public function test_cross_tenant_employee_and_document_are_not_found(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employeeA = $this->makeEmployee($companyA);
        $employeeB = $this->makeEmployee($companyB);
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');

        $this->actingAs($ownerA)->post("/employees/{$employeeB->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employeeB),
        ])->assertNotFound();

        $this->actingAs($ownerB)->post("/employees/{$employeeB->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employeeB),
        ])->assertSessionDoesntHaveErrors();
        $documentB = Document::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($ownerA)
            ->get("/employees/{$employeeA->id}/documents/{$documentB->id}/download")
            ->assertNotFound();

        $this->actingAs($ownerA)
            ->get("/employees/{$employeeB->id}/documents/{$documentB->id}/download")
            ->assertNotFound();
    }

    public function test_document_cannot_be_downloaded_through_a_different_employee_of_the_same_company(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employeeOne = $this->makeEmployee($company);
        $employeeTwo = $this->makeEmployee($company);

        $this->actingAs($owner)->post("/employees/{$employeeOne->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employeeOne),
        ])->assertSessionDoesntHaveErrors();
        $document = Document::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner)
            ->get("/employees/{$employeeTwo->id}/documents/{$document->id}/download")
            ->assertNotFound();
    }

    public function test_missing_stored_file_returns_not_found(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->upload($employee),
        ])->assertSessionDoesntHaveErrors();
        $document = Document::withoutGlobalScopes()->firstOrFail();
        Storage::disk('local')->delete($document->path);

        $this->actingAs($owner)
            ->get("/employees/{$employee->id}/documents/{$document->id}/download")
            ->assertNotFound();
    }
}

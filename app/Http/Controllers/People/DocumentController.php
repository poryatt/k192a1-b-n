<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreDocumentRequest;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function store(StoreDocumentRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('file');
        $content = $file->get();
        $detectedMime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
        $extension = Document::ALLOWED_MIME_EXTENSIONS[$detectedMime] ?? null;

        // The request rule already verifies content, but never trust an
        // undetected MIME at storage time.
        abort_if($extension === null, 422);

        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName(), $extension);
        $path = sprintf('employee-documents/%d/%s.%s', $employee->company_id, Str::uuid()->toString(), $extension);

        Storage::disk('local')->put($path, $content);

        try {
            DB::transaction(function () use ($employee, $request, $data, $content, $detectedMime, $originalName, $path): void {
                $document = Document::create([
                    'company_id' => $employee->company_id,
                    'employee_id' => $employee->id,
                    'uploaded_by' => $request->user()->id,
                    'type' => $data['type'],
                    'title' => $data['title'] ?? null,
                    'original_name' => $originalName,
                    'mime_type' => $detectedMime,
                    'size_bytes' => strlen($content),
                    'path' => $path,
                    'file_hash' => hash('sha256', $content),
                ]);

                AuditLog::record(
                    action: 'document.uploaded',
                    entityType: Document::class,
                    entityId: $document->id,
                    companyId: $document->company_id,
                    after: $document->only([
                        'employee_id', 'type', 'title', 'original_name',
                        'mime_type', 'size_bytes', 'file_hash', 'uploaded_by',
                    ]),
                );
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'مدرک بارگذاری شد.');
    }

    public function download(Employee $employee, Document $document): BinaryFileResponse|View
    {
        abort_unless($document->employee_id === $employee->id, 404);
        $this->authorize('view', $document);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        return response()->download(
            $disk->path($document->path),
            $document->original_name,
            [
                'Content-Type' => $document->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    private function sanitizeOriginalName(string $name, string $extension): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $base = preg_replace('/[\x00-\x1F\x7F]/u', '', $base) ?? '';
        $base = trim($base);

        if ($base === '' || $base === '.' || $base === '..') {
            $base = 'document.'.$extension;
        }

        return mb_substr($base, 0, 150);
    }
}

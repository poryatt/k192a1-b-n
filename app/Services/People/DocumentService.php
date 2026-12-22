<?php

namespace App\Services\People;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Employee;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class DocumentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function store(Employee $employee, int $uploadedBy, array $data, UploadedFile $file): Document
    {
        $content = $file->get();
        $detectedMime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
        $extension = Document::ALLOWED_MIME_EXTENSIONS[$detectedMime] ?? null;

        // The request rule already verifies content, but never trust an
        // undetected MIME at storage time.
        abort_if($extension === null, 422);

        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName(), $extension);
        $path = sprintf('employee-documents/%d/%s.%s', $employee->company_id, Str::uuid()->toString(), $extension);

        Storage::disk('local')->put($path, Crypt::encryptString($content));

        try {
            return DB::transaction(function () use ($employee, $uploadedBy, $data, $content, $detectedMime, $originalName, $path): Document {
                $document = Document::create([
                    'company_id' => $employee->company_id,
                    'employee_id' => $employee->id,
                    'uploaded_by' => $uploadedBy,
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

                return $document;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }

    public function download(Document $document): BinaryFileResponse
    {
        $path = (string) $document->path;
        $prefix = sprintf('employee-documents/%d/', $document->company_id);

        if (! str_starts_with($path, $prefix) || str_contains($path, '..')) {
            throw new NotFoundHttpException;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            throw new NotFoundHttpException;
        }

        $stored = $disk->get($path);

        if (! is_string($stored)) {
            throw new NotFoundHttpException;
        }

        try {
            $bytes = Crypt::decryptString($stored);
        } catch (DecryptException) {
            throw new NotFoundHttpException;
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'kabin-document-');

        if ($temporaryPath === false) {
            throw new NotFoundHttpException;
        }

        try {
            if (file_put_contents($temporaryPath, $bytes) === false) {
                throw new NotFoundHttpException;
            }

            AuditLog::record(
                action: 'document.downloaded',
                entityType: Document::class,
                entityId: $document->id,
                companyId: $document->company_id,
                after: $document->only([
                    'employee_id', 'type', 'title', 'original_name',
                    'mime_type', 'size_bytes', 'file_hash',
                ]),
            );

            $response = response()->download(
                $temporaryPath,
                $document->original_name,
                [
                    'Content-Type' => $document->mime_type,
                    'X-Content-Type-Options' => 'nosniff',
                ],
            );

            $response->deleteFileAfterSend(true);

            return $response;
        } catch (\Throwable $exception) {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }

            throw $exception;
        }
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

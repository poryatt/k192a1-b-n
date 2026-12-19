<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreDocumentRequest;
use App\Models\Document;
use App\Models\Employee;
use App\Services\People\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documentService) {}

    public function store(StoreDocumentRequest $request, Employee $employee): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $this->documentService->store(
            $employee,
            $request->user()->id,
            $request->validated(),
            $file,
        );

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
}

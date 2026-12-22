<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreDocumentRequest;
use App\Models\Document;
use App\Models\Employee;
use App\Services\People\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documentService) {}

    public function store(StoreDocumentRequest $request, Employee $employee): RedirectResponse
    {
        $this->authorize('create', Document::class);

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

    public function download(Employee $employee, Document $document): BinaryFileResponse
    {
        abort_unless($document->employee_id === $employee->id, 404);
        $this->authorize('view', $document);

        return $this->documentService->download($document);
    }
}

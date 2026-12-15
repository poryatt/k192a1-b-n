<section class="card" id="documents" aria-labelledby="documents-title">
    <div class="card__header">
        <h2 class="card__title" id="documents-title">
            <x-icon name="file" :size="18" />
            مدارک
            <span class="count-pill"><x-fa-num :value="$employee->documents->count()" /></span>
        </h2>
    </div>

    <div class="card__body">
        @if ($employee->documents->isEmpty())
            <div class="empty-state empty-state--flush">
                <p>مدرکی برای این کارمند بارگذاری نشده است.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">مدارک کارمند</caption>
                    <thead>
                        <tr role="row">
                            <th scope="col" role="columnheader">عنوان</th>
                            <th scope="col" role="columnheader">نوع</th>
                            <th scope="col" role="columnheader">فایل</th>
                            <th scope="col" role="columnheader">حجم</th>
                            <th scope="col" role="columnheader">بارگذاری</th>
                            <th scope="col" role="columnheader">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employee->documents as $document)
                            <tr role="row">
                                <td role="cell"><span class="cell-label">عنوان</span>{{ $document->title ?: $document->original_name }}</td>
                                <td role="cell"><span class="cell-label">نوع</span>{{ \App\Models\Document::TYPES[$document->type] ?? $document->type }}</td>
                                <td role="cell"><span class="cell-label">فایل</span><span class="ltr">{{ $document->original_name }}</span></td>
                                <td role="cell"><span class="cell-label">حجم</span><x-fa-num :value="number_format((int) ceil($document->size_bytes / 1024))" /> کیلوبایت</td>
                                <td role="cell">
                                    <span class="cell-label">بارگذاری</span>
                                    @php($created = \App\Support\Jalali::date($document->created_at))
                                    @if ($created)
                                        <x-fa-num :value="$created" />
                                    @else
                                        —
                                    @endif
                                    @if ($document->uploader)
                                        <span class="field__hint">{{ $document->uploader->name }}</span>
                                    @endif
                                </td>
                                <td role="cell" class="table-actions-cell">
                                    <span class="cell-label">عملیات</span>
                                    <a class="text-link" href="{{ route('documents.download', [$employee, $document]) }}">دریافت</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @can('update', $employee)
            <hr class="divider">
            <h3>بارگذاری مدرک جدید</h3>
            <form method="POST" action="{{ route('documents.store', $employee) }}" enctype="multipart/form-data" class="form">
                @csrf
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label class="field__label" for="document_type">نوع مدرک</label>
                        <select id="document_type" name="type" class="select @error('type') is-invalid @enderror" required>
                            @foreach (\App\Models\Document::TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label class="field__label" for="document_title">عنوان (اختیاری)</label>
                        <input id="document_title" name="title" class="input @error('title') is-invalid @enderror" value="{{ old('title') }}" maxlength="150">
                        @error('title')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="field">
                    <label class="field__label" for="document_file">فایل</label>
                    <input id="document_file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input @error('file') is-invalid @enderror" required>
                    <p class="field__hint">فقط PDF، JPG، PNG و WEBP تا حجم ۵ مگابایت. فایل در فضای خصوصی ذخیره می‌شود و فقط از همین صفحه قابل دریافت است.</p>
                    @error('file')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn--secondary">بارگذاری مدرک</button>
            </form>
        @endcan
    </div>
</section>

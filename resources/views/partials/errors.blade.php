{{-- Read-only error summary. Kept visually consistent with form field errors. --}}
@if ($errors->any())
    <div class="alert alert--danger" role="alert" tabindex="-1" id="form-errors">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">لطفاً خطاهای زیر را برطرف کنید:</span>
            <span class="alert__body">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </span>
        </span>
    </div>
@endif

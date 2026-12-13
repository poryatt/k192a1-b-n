@if ($errors->any())
    <div class="notice notice--danger" role="alert" tabindex="-1" id="form-errors">
        <strong>لطفاً خطاهای زیر را برطرف کنید:</strong>
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

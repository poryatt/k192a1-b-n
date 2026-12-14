{{-- Read-only error summary. Keep field errors adjacent to fields. --}}
@php
    $linkFields = $linkFields ?? false;
    $summaryNote = $summaryNote ?? null;
@endphp

@if ($errors->any())
    <div class="alert alert--danger" role="alert" tabindex="-1" id="form-errors">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">لطفاً خطاهای زیر را برطرف کنید:</span>
            <span class="alert__body">
                <ul>
                    @foreach ($errors->keys() as $key)
                        <li>
                            @if ($linkFields)
                                <a href="#{{ $key }}">{{ $errors->first($key) }}</a>
                            @else
                                {{ $errors->first($key) }}
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($summaryNote)
                    <span class="validation-note">{{ $summaryNote }}</span>
                @endif
            </span>
        </span>
    </div>
@endif

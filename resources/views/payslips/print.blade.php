<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>فیش حقوقی — کابین حقوق و بیمه ۱۴۰۵</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}?v=5.3.9">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="payslip-print">
    <main>
        <div class="payslip-pages">
            @foreach ($slips as $slip)
                @php
                    $data = $slip['data'];
                    $jalali = static fn (?string $value): string => $value === null
                        ? '—'
                        : (string) \App\Support\Jalali::date(\Carbon\CarbonImmutable::parse($value));
                @endphp
                <article class="payslip-page">
                    <h1>فیش حقوقی</h1>

                    @if ($data['is_synthetic'])
                        <p class="payslip-badge-synthetic">دادهٔ ساختگی — غیرتولیدی</p>
                    @endif
                    @if ($data['negative_net'])
                        <p class="payslip-negative">خالص منفی محاسبه‌شده — نیازمند بازبینی</p>
                    @endif

                    <div class="payslip-meta">
                        <span>شرکت: {{ $data['company_name'] }}</span>
                        <span>شمارهٔ کارمند: <bdi>{{ $data['employee_no'] }}</bdi></span>
                        <span>نام کارمند: {{ $data['employee_name'] }}</span>
                        <span>دورهٔ کارکرد: {{ $data['period_label'] }} (<x-fa-num :value="$jalali($data['period_start'])" /> تا <x-fa-num :value="$jalali($data['period_end'])" />)</span>
                        <span>شمارهٔ اجرا: <x-fa-num :value="$data['run_no']" /> — نسخه <x-fa-num :value="$data['version']" /></span>
                        <span>تاریخ تولید: <x-fa-num :value="\App\Support\Jalali::dateTime(\Carbon\CarbonImmutable::parse($data['generated_at']))" /></span>
                    </div>

                    <table class="payslip-table">
                        <thead>
                            <tr>
                                <th scope="col">شرح</th>
                                <th scope="col">دسته</th>
                                <th scope="col">مبلغ (ریال)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['lines'] as $line)
                                <tr>
                                    <td>{{ $line['label_fa'] }}</td>
                                    <td>{{ $line['category_label_fa'] }}</td>
                                    <td><x-fa-num :value="$line['amount_rial']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <table class="payslip-table payslip-totals">
                        <tbody>
                            <tr><th scope="row">جمع درآمد (ریال)</th><td><x-fa-num :value="$data['totals']['gross_rial']" /></td></tr>
                            <tr><th scope="row">کسور (ریال)</th><td><x-fa-num :value="$data['totals']['deduction_rial']" /></td></tr>
                            <tr><th scope="row">قانونی (ریال)</th><td><x-fa-num :value="$data['totals']['statutory_rial']" /></td></tr>
                            <tr><th scope="row">خالص پرداختی (ریال)</th><td><x-fa-num :value="$data['totals']['net_rial']" /></td></tr>
                            <tr><th scope="row">هزینهٔ کارفرما (ریال)</th><td><x-fa-num :value="$data['totals']['employer_cost_rial']" /></td></tr>
                        </tbody>
                    </table>

                    <footer class="payslip-footer">
                        <p>این فیش از رونوشت تغییرناپذیر دورهٔ حقوق تولید شده است.</p>
                        <p>اثر انگشت: <span class="payslip-checksum">{{ $slip['checksum'] }}</span></p>
                        <p class="payslip-hint">برای چاپ از منوی مرورگر استفاده کنید.</p>
                    </footer>
                </article>
            @endforeach
        </div>

        @if ($batch !== null)
            <p class="payslip-footer payslip-batch-footer">صفحهٔ {{ \App\Support\Jalali::toPersianDigits((string) $batch['page']) }} از {{ \App\Support\Jalali::toPersianDigits((string) $batch['last_page']) }} — حداکثر ۲۵۰ فیش در هر صفحه</p>
        @endif
    </main>
</body>
</html>

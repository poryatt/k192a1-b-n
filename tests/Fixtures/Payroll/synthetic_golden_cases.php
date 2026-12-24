<?php

/**
 * W2-PAY-08 synthetic golden fixtures (20 cases).
 *
 * Every case is hand-computed and synthetic — not an accountant-approved case.
 * None of the keys or values is a legal, tax, insurance or labour rule.
 * The accountant-approved golden set is W5-GOLDEN-01 (after G4).
 *
 * Shape of a case:
 *   id, title_fa, note,
 *   values: [key => [type, value, ?unit]],
 *   lines:  [[key, category, quantity, basis, sort], ...] (input order),
 *   expected: lines in deterministic output order [key, category, amount, ?basis],
 *             plus gross_rial, deduction_rial, net_rial, employer_cost_rial.
 */
return [
    'meta' => [
        'label' => 'synthetic — not an accountant-approved case',
        'notice' => 'همهٔ سنجه‌ها ساختگی و دستی محاسبه شده‌اند؛ این مجموعه سنجهٔ طلایی تأییدشدهٔ حسابدار (W5-GOLDEN-01 / G4) نیست.',
        'rounding' => 'half-up at the line boundary (candidate, pending accountant approval)',
    ],
    'total_checksum' => '2e7ea6e1a7ce22b0f7e67cdad710194668fe74926eda1934304570756d848d35',
    'cases' => [
        [
            'id' => 'G01',
            'title_fa' => 'ورودی خالی',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1_000_000, 'rial'],
            ],
            'lines' => [],
            'expected' => [
                'lines' => [],
                'gross_rial' => 0,
                'deduction_rial' => 0,
                'net_rial' => 0,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G02',
            'title_fa' => 'گرد کردن نیم‌ریال به بالا',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '0.5', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 1],
                ],
                'gross_rial' => 1,
                'deduction_rial' => 0,
                'net_rial' => 1,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G03',
            'title_fa' => 'کمتر از نیم‌ریال به پایین',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '0.499999', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 0],
                ],
                'gross_rial' => 0,
                'deduction_rial' => 0,
                'net_rial' => 0,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G04',
            'title_fa' => 'بیش از نیم‌ریال به بالا',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '0.500001', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 1],
                ],
                'gross_rial' => 1,
                'deduction_rial' => 0,
                'net_rial' => 1,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G05',
            'title_fa' => 'گرد کردن نیم‌ریال روی ضریب بزرگ‌تر',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 3, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '2.5', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 8],
                ],
                'gross_rial' => 8,
                'deduction_rial' => 0,
                'net_rial' => 8,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G06',
            'title_fa' => 'چند ردیف درآمد',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1_000_000, 'rial'],
                'synthetic.golden.allowance' => ['int', 500_000, 'rial'],
                'synthetic.golden.bonus' => ['int', 250_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.allowance', 'category' => 'earning', 'quantity' => '2', 'basis' => [], 'sort' => 20],
                ['key' => 'synthetic.golden.bonus', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 30],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 1_000_000],
                    ['key' => 'synthetic.golden.allowance', 'category' => 'earning', 'amount' => 1_000_000],
                    ['key' => 'synthetic.golden.bonus', 'category' => 'earning', 'amount' => 250_000],
                ],
                'gross_rial' => 2_250_000,
                'deduction_rial' => 0,
                'net_rial' => 2_250_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G07',
            'title_fa' => 'چند ردیف کسور',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.insurance' => ['int', 300_000, 'rial'],
                'synthetic.golden.loan' => ['int', 200_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.insurance', 'category' => 'deduction', 'quantity' => '1', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.loan', 'category' => 'deduction', 'quantity' => '2', 'basis' => [], 'sort' => 20],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.insurance', 'category' => 'deduction', 'amount' => 300_000],
                    ['key' => 'synthetic.golden.loan', 'category' => 'deduction', 'amount' => 400_000],
                ],
                'gross_rial' => 0,
                'deduction_rial' => 700_000,
                'net_rial' => -700_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G08',
            'title_fa' => 'ترکیب یک درآمد و یک کسور',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1_000_000, 'rial'],
                'synthetic.golden.insurance' => ['int', 250_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.insurance', 'category' => 'deduction', 'quantity' => '1', 'basis' => [], 'sort' => 20],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 1_000_000],
                    ['key' => 'synthetic.golden.insurance', 'category' => 'deduction', 'amount' => 250_000],
                ],
                'gross_rial' => 1_000_000,
                'deduction_rial' => 250_000,
                'net_rial' => 750_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G09',
            'title_fa' => 'فقط هزینهٔ کارفرما',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.employer' => ['int', 500_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.employer', 'category' => 'employer_cost', 'quantity' => '1', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.employer', 'category' => 'employer_cost', 'amount' => 500_000],
                ],
                'gross_rial' => 0,
                'deduction_rial' => 0,
                'net_rial' => 0,
                'employer_cost_rial' => 500_000,
            ],
        ],
        [
            'id' => 'G10',
            'title_fa' => 'ترکیب کامل درآمد، کسور و هزینهٔ کارفرما',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 2_000_000, 'rial'],
                'synthetic.golden.insurance' => ['int', 400_000, 'rial'],
                'synthetic.golden.employer' => ['int', 600_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.insurance', 'category' => 'deduction', 'quantity' => '1', 'basis' => [], 'sort' => 20],
                ['key' => 'synthetic.golden.employer', 'category' => 'employer_cost', 'quantity' => '1', 'basis' => [], 'sort' => 30],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 2_000_000],
                    ['key' => 'synthetic.golden.insurance', 'category' => 'deduction', 'amount' => 400_000],
                    ['key' => 'synthetic.golden.employer', 'category' => 'employer_cost', 'amount' => 600_000],
                ],
                'gross_rial' => 2_000_000,
                'deduction_rial' => 400_000,
                'net_rial' => 1_600_000,
                'employer_cost_rial' => 600_000,
            ],
        ],
        [
            'id' => 'G11',
            'title_fa' => 'مقادیر بزرگ درآمد',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 9_000_000_000, 'rial'],
                'synthetic.golden.allowance' => ['int', 1_000_000_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '1000', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.allowance', 'category' => 'earning', 'quantity' => '500', 'basis' => [], 'sort' => 20],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 9_000_000_000_000],
                    ['key' => 'synthetic.golden.allowance', 'category' => 'earning', 'amount' => 500_000_000_000],
                ],
                'gross_rial' => 9_500_000_000_000,
                'deduction_rial' => 0,
                'net_rial' => 9_500_000_000_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G12',
            'title_fa' => 'درآمد و کسور بزرگ هم‌اندازه',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 9_000_000_000, 'rial'],
                'synthetic.golden.deduction' => ['int', 1_000_000_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '1000', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.deduction', 'category' => 'deduction', 'quantity' => '9000', 'basis' => [], 'sort' => 20],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 9_000_000_000_000],
                    ['key' => 'synthetic.golden.deduction', 'category' => 'deduction', 'amount' => 9_000_000_000_000],
                ],
                'gross_rial' => 9_000_000_000_000,
                'deduction_rial' => 9_000_000_000_000,
                'net_rial' => 0,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G13',
            'title_fa' => 'نرخ اعشاری روی مبلغ بزرگ',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.rate' => ['decimal', '0.07'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.rate', 'category' => 'earning', 'quantity' => '3000000', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.rate', 'category' => 'earning', 'amount' => 210_000],
                ],
                'gross_rial' => 210_000,
                'deduction_rial' => 0,
                'net_rial' => 210_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G14',
            'title_fa' => 'اعشاری تکرارشونده نزدیک یک',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.rate' => ['decimal', '0.333333'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.rate', 'category' => 'earning', 'quantity' => '3', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.rate', 'category' => 'earning', 'amount' => 1],
                ],
                'gross_rial' => 1,
                'deduction_rial' => 0,
                'net_rial' => 1,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G15',
            'title_fa' => 'نرخ اعشاری دقیق',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.rate' => ['decimal', '1.000000'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.rate', 'category' => 'earning', 'quantity' => '1234567', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.rate', 'category' => 'earning', 'amount' => 1_234_567],
                ],
                'gross_rial' => 1_234_567,
                'deduction_rial' => 0,
                'net_rial' => 1_234_567,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G16',
            'title_fa' => 'ضریب صفر',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 1_000_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '0', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 0],
                ],
                'gross_rial' => 0,
                'deduction_rial' => 0,
                'net_rial' => 0,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G17',
            'title_fa' => 'مبنای خالی',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 750_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.base', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.base', 'category' => 'earning', 'amount' => 750_000, 'basis' => []],
                ],
                'gross_rial' => 750_000,
                'deduction_rial' => 0,
                'net_rial' => 750_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G18',
            'title_fa' => 'مبنای تودرتو حفظ می‌شود',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.base' => ['int', 750_000, 'rial'],
            ],
            'lines' => [
                [
                    'key' => 'synthetic.golden.base',
                    'category' => 'earning',
                    'quantity' => '1',
                    'basis' => ['days' => 30, 'meta' => ['z' => 1, 'a' => 2]],
                    'sort' => 10,
                ],
            ],
            'expected' => [
                'lines' => [
                    [
                        'key' => 'synthetic.golden.base',
                        'category' => 'earning',
                        'amount' => 750_000,
                        'basis' => ['days' => 30, 'meta' => ['z' => 1, 'a' => 2]],
                    ],
                ],
                'gross_rial' => 750_000,
                'deduction_rial' => 0,
                'net_rial' => 750_000,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G19',
            'title_fa' => 'ترتیب مساوی با کلید قاعده شکسته می‌شود',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.a' => ['int', 1, 'rial'],
                'synthetic.golden.b' => ['int', 2, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.b', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
                ['key' => 'synthetic.golden.a', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.a', 'category' => 'earning', 'amount' => 1],
                    ['key' => 'synthetic.golden.b', 'category' => 'earning', 'amount' => 2],
                ],
                'gross_rial' => 3,
                'deduction_rial' => 0,
                'net_rial' => 3,
                'employer_cost_rial' => 0,
            ],
        ],
        [
            'id' => 'G20',
            'title_fa' => 'ده ردیف درآمد',
            'note' => 'synthetic — not an accountant-approved case',
            'values' => [
                'synthetic.golden.line01' => ['int', 100_000, 'rial'],
                'synthetic.golden.line02' => ['int', 200_000, 'rial'],
                'synthetic.golden.line03' => ['int', 300_000, 'rial'],
                'synthetic.golden.line04' => ['int', 400_000, 'rial'],
                'synthetic.golden.line05' => ['int', 500_000, 'rial'],
                'synthetic.golden.line06' => ['int', 600_000, 'rial'],
                'synthetic.golden.line07' => ['int', 700_000, 'rial'],
                'synthetic.golden.line08' => ['int', 800_000, 'rial'],
                'synthetic.golden.line09' => ['int', 900_000, 'rial'],
                'synthetic.golden.line10' => ['int', 1_000_000, 'rial'],
            ],
            'lines' => [
                ['key' => 'synthetic.golden.line10', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 100],
                ['key' => 'synthetic.golden.line09', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 90],
                ['key' => 'synthetic.golden.line08', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 80],
                ['key' => 'synthetic.golden.line07', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 70],
                ['key' => 'synthetic.golden.line06', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 60],
                ['key' => 'synthetic.golden.line05', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 50],
                ['key' => 'synthetic.golden.line04', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 40],
                ['key' => 'synthetic.golden.line03', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 30],
                ['key' => 'synthetic.golden.line02', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 20],
                ['key' => 'synthetic.golden.line01', 'category' => 'earning', 'quantity' => '1', 'basis' => [], 'sort' => 10],
            ],
            'expected' => [
                'lines' => [
                    ['key' => 'synthetic.golden.line01', 'category' => 'earning', 'amount' => 100_000],
                    ['key' => 'synthetic.golden.line02', 'category' => 'earning', 'amount' => 200_000],
                    ['key' => 'synthetic.golden.line03', 'category' => 'earning', 'amount' => 300_000],
                    ['key' => 'synthetic.golden.line04', 'category' => 'earning', 'amount' => 400_000],
                    ['key' => 'synthetic.golden.line05', 'category' => 'earning', 'amount' => 500_000],
                    ['key' => 'synthetic.golden.line06', 'category' => 'earning', 'amount' => 600_000],
                    ['key' => 'synthetic.golden.line07', 'category' => 'earning', 'amount' => 700_000],
                    ['key' => 'synthetic.golden.line08', 'category' => 'earning', 'amount' => 800_000],
                    ['key' => 'synthetic.golden.line09', 'category' => 'earning', 'amount' => 900_000],
                    ['key' => 'synthetic.golden.line10', 'category' => 'earning', 'amount' => 1_000_000],
                ],
                'gross_rial' => 5_500_000,
                'deduction_rial' => 0,
                'net_rial' => 5_500_000,
                'employer_cost_rial' => 0,
            ],
        ],
    ],
];

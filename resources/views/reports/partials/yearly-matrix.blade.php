<style>
    .yearly-matrix-scope,
    .yearly-matrix-scope * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .yearly-matrix-scope .bs-cell-present {
        background-color: #fef08a !important;
        color: #713f12 !important;
        font-weight: 700;
    }

    .yearly-matrix-scope .bs-cell-absent {
        background-color: #fee2e2 !important;
        color: #b91c1c !important;
        font-weight: 700;
    }

    .yearly-matrix-scope .bs-cell-weekly-off {
        background-color: #fecaca !important;
        color: #991b1b !important;
        font-weight: 700;
    }

    .yearly-matrix-scope .bs-cell-holiday {
        background-color: #dbeafe !important;
        color: #1e40af !important;
        font-weight: 700;
    }

    .yearly-matrix-table th,
    .yearly-matrix-table td {
        border: 1px solid #cbd5e1;
    }

    @media print {
        .yearly-matrix-wrap {
            overflow: visible !important;
        }

        .yearly-matrix-table {
            width: 100% !important;
            border-collapse: collapse !important;
            table-layout: fixed !important;
        }

        .yearly-matrix-table th,
        .yearly-matrix-table td {
            border: 1px solid #475569 !important;
            padding: 2px !important;
            font-size: 7px !important;
            line-height: 1.15 !important;
        }
    }
</style>

<div class="yearly-matrix-scope">
    @if (! is_array($yearlyMatrix) || empty($yearlyMatrix['employee']) || empty($yearlyMatrix['months']))
        <div class="px-6 py-10 text-center text-sm text-slate-500">
            Select an employee to view the yearly attendance matrix.
        </div>
    @else
        <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
            <h2 class="text-center text-sm font-bold text-slate-900">{{ $yearlyMatrix['heading'] }}</h2>
            <p class="mt-1 text-center text-xs text-slate-600">
                BS Year: {{ \App\Support\BikramSambat::toNepaliDigits($yearlyMatrix['bs_year']) }}
                &middot; Employee: {{ $yearlyMatrix['employee']->full_name_ne ?? $yearlyMatrix['employee']->full_name_en ?? $yearlyMatrix['employee']->full_name }}
                &middot; PIN: {{ $yearlyMatrix['employee']->emp_pin }}
                &middot; Code: {{ $yearlyMatrix['employee']->sanket_number ?? '—' }}
                &middot; Designation: {{ $yearlyMatrix['employee']->designation?->title ?? '—' }}
                &middot; Department: {{ $yearlyMatrix['employee']->department?->name ?? '—' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-x-4 gap-y-1 border-b border-slate-200 px-4 py-2 text-xs text-slate-700">
            <span class="font-semibold">Legend / संकेत:</span>
            <span class="bs-cell-present rounded px-1.5 py-0.5">हा = Present</span>
            <span class="bs-cell-absent rounded px-1.5 py-0.5">अनु = Absent</span>
            <span class="bs-cell-weekly-off rounded px-1.5 py-0.5">सा.बि. = Weekly Off</span>
            <span class="bs-cell-holiday rounded px-1.5 py-0.5">बिदा = Holiday</span>
        </div>

        <div class="yearly-matrix-wrap overflow-x-auto">
            <table class="yearly-matrix-table min-w-full border-collapse text-center text-xs">
                <thead>
                    <tr class="bg-slate-100 text-slate-700">
                        <th class="whitespace-nowrap px-2 py-1.5 text-left">महिना</th>
                        @for ($day = 1; $day <= 32; $day++)
                            <th class="px-1 py-1.5">{{ \App\Support\BikramSambat::toNepaliDigits($day) }}</th>
                        @endfor
                        <th class="bs-cell-present px-1 py-1.5">हा</th>
                        <th class="bs-cell-absent px-1 py-1.5">अनु</th>
                        <th class="bs-cell-weekly-off px-1 py-1.5">सा.बि.</th>
                        <th class="bs-cell-holiday px-1 py-1.5">बिदा</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($yearlyMatrix['months'] as $month)
                        <tr>
                            <th class="whitespace-nowrap bg-slate-50 px-2 py-1.5 text-left">{{ $month['month_name'] }}</th>
                            @for ($day = 1; $day <= 32; $day++)
                                @php
                                    $cell = $month['days'][$day] ?? null;
                                    $cellClass = match ($cell['type'] ?? null) {
                                        'present' => 'bs-cell-present',
                                        'absent' => 'bs-cell-absent',
                                        'weekly_off' => 'bs-cell-weekly-off',
                                        'holiday' => 'bs-cell-holiday',
                                        default => 'bg-slate-50 text-slate-400',
                                    };
                                @endphp
                                <td class="{{ $cellClass }}" title="{{ $cell['title'] ?? '' }}">{{ $cell['code'] ?? '—' }}</td>
                            @endfor
                            <td class="font-semibold">{{ \App\Support\BikramSambat::toNepaliDigits($month['counts']['present']) }}</td>
                            <td class="font-semibold">{{ \App\Support\BikramSambat::toNepaliDigits($month['counts']['absent']) }}</td>
                            <td class="font-semibold">{{ \App\Support\BikramSambat::toNepaliDigits($month['counts']['weekly_off']) }}</td>
                            <td class="font-semibold">{{ \App\Support\BikramSambat::toNepaliDigits($month['counts']['holiday']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-slate-100 font-bold text-slate-800">
                        <th class="px-2 py-1.5 text-left">जम्मा</th>
                        @for ($day = 1; $day <= 32; $day++)
                            <td></td>
                        @endfor
                        <td>{{ \App\Support\BikramSambat::toNepaliDigits($yearlyMatrix['totals']['present']) }}</td>
                        <td>{{ \App\Support\BikramSambat::toNepaliDigits($yearlyMatrix['totals']['absent']) }}</td>
                        <td>{{ \App\Support\BikramSambat::toNepaliDigits($yearlyMatrix['totals']['weekly_off']) }}</td>
                        <td>{{ \App\Support\BikramSambat::toNepaliDigits($yearlyMatrix['totals']['holiday']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

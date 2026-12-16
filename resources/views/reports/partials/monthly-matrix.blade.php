<style>
    .bs-matrix-scope,
    .bs-matrix-scope * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .bs-cell-present {
        background-color: #fef08a !important;
        color: #713f12 !important;
        font-weight: 700;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .bs-cell-absent {
        background-color: #fee2e2 !important;
        color: #b91c1c !important;
        font-weight: 700;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .bs-cell-weekly-off {
        background-color: #fecaca !important;
        color: #991b1b !important;
        font-weight: 700;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .bs-cell-holiday {
        background-color: #dbeafe !important;
        color: #1e40af !important;
        font-weight: 700;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .bs-matrix-table th,
    .bs-matrix-table td {
        border: 1px solid #cbd5e1;
    }

    .bs-day-header {
        min-width: 2.35rem;
        white-space: normal;
        line-height: 1.15;
    }

    @media print {
        .bs-matrix-wrap {
            overflow: visible !important;
        }

        .bs-matrix-table {
            width: 100% !important;
            border-collapse: collapse !important;
            table-layout: auto !important;
        }

        .bs-matrix-table th,
        .bs-matrix-table td {
            border: 1px solid #475569 !important;
            padding: 2px 2px !important;
            font-size: 8.5px !important;
            line-height: 1.15 !important;
        }

        .bs-day-header {
            min-width: 19px !important;
            max-width: 24px !important;
            font-size: 7.5px !important;
        }

        .bs-sticky-col {
            position: static !important;
            box-shadow: none !important;
        }
    }
</style>

<div class="bs-matrix-scope">
    {{-- Legend / Key --}}
    <div class="px-4 sm:px-6 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700">
            <span class="font-semibold text-slate-600 uppercase tracking-wider mr-1">Legend / संकेत:</span>
            <span class="inline-flex items-center gap-1.5 rounded border border-yellow-300 px-2 py-0.5 bs-cell-present">
                <span>हा</span>
                <span class="font-normal">= Present (हाजिर)</span>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded border border-red-300 px-2 py-0.5 bs-cell-absent">
                <span>अनु</span>
                <span class="font-normal">= Absent (अनुपस्थित)</span>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded border border-red-400 px-2 py-0.5 bs-cell-weekly-off">
                <span>सा.बि.</span>
                <span class="font-normal">= Weekly Off (साप्ताहिक बिदा)</span>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded border border-blue-300 px-2 py-0.5 bs-cell-holiday">
                <span>बिदा</span>
                <span class="font-normal">= Public Holiday (सार्वजनिक बिदा)</span>
            </span>
        </div>
        <div class="text-xs font-medium text-slate-600">
            Month: <strong class="text-slate-900">{{ $label }}</strong>
            &middot; Employees: <strong class="text-slate-900">{{ \App\Support\BikramSambat::toNepaliDigits(count($rows)) }}</strong>
        </div>
    </div>

    {{-- Monthly Matrix Table --}}
    <div class="bs-matrix-wrap overflow-x-auto">
        <table class="bs-matrix-table min-w-full border-collapse text-xs">
            <thead>
                <tr class="bg-slate-100 text-slate-700">
                    <th class="px-2 py-2 text-center font-semibold whitespace-nowrap">क्र.सं.</th>
                    <th class="px-2 py-2 text-left font-semibold whitespace-nowrap">Code / PIN</th>
                    <th class="px-2.5 py-2 text-left font-semibold whitespace-nowrap">Employee Name</th>
                    <th class="px-2.5 py-2 text-left font-semibold whitespace-nowrap">Designation</th>
                    @foreach ($matrixDays as $day)
                        <th
                            class="bs-day-header px-1 py-1.5 text-center font-semibold {{ ! empty($day['is_weekly_off']) ? 'bg-red-50 text-red-700' : 'text-slate-700' }}"
                            title="{{ $day['ad_date'] }}"
                        >{{ $day['header_label'] }}</th>
                    @endforeach
                    <th class="px-1.5 py-2 text-center font-semibold bs-cell-present whitespace-nowrap" title="Total Present">हा</th>
                    <th class="px-1.5 py-2 text-center font-semibold bs-cell-absent whitespace-nowrap" title="Total Absent">अनु</th>
                    <th class="px-1.5 py-2 text-center font-semibold bs-cell-weekly-off whitespace-nowrap" title="Total Weekly Off">सा.बि.</th>
                    <th class="px-1.5 py-2 text-center font-semibold bs-cell-holiday whitespace-nowrap" title="Total Public Holiday">बिदा</th>
                </tr>
            </thead>
            <tbody class="bg-white">
                @forelse ($rows as $index => $row)
                    @php
                        $emp = $row['employee'];
                        $dailyCells = $row['daily_cells'] ?? [];
                        $counts = $row['matrix_counts'] ?? ['present' => 0, 'absent' => 0, 'weekly_off' => 0, 'holiday' => 0];
                        $empCode = $emp->sanket_number ? $emp->sanket_number.' / '.$emp->emp_pin : $emp->emp_pin;
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-2 py-1.5 text-center font-mono text-slate-600 whitespace-nowrap">{{ \App\Support\BikramSambat::toNepaliDigits($index + 1) }}</td>
                        <td class="px-2 py-1.5 font-mono text-slate-700 whitespace-nowrap">{{ $empCode }}</td>
                        <td class="px-2.5 py-1.5 font-medium text-slate-900 whitespace-nowrap">
                            {{ $emp->full_name_en ?? $emp->full_name }}
                            @if ($emp->full_name_ne)
                                <span class="block text-[10px] font-normal text-slate-500">{{ $emp->full_name_ne }}</span>
                            @endif
                        </td>
                        <td class="px-2.5 py-1.5 text-slate-600 whitespace-nowrap">{{ $emp->designation?->title ?? '—' }}</td>
                        @foreach ($matrixDays as $day)
                            @php
                                $cell = $dailyCells[$day['ad_date']] ?? ['code' => 'अनु', 'type' => 'absent', 'title' => 'Absent'];
                                $cellClass = match ($cell['type']) {
                                    'present' => 'bs-cell-present',
                                    'weekly_off' => 'bs-cell-weekly-off',
                                    'holiday' => 'bs-cell-holiday',
                                    default => 'bs-cell-absent',
                                };
                            @endphp
                            <td
                                class="px-1 py-1.5 text-center whitespace-nowrap {{ $cellClass }}"
                                title="{{ $day['header_label'] }} — {{ $cell['title'] }}"
                            >{{ $cell['code'] }}</td>
                        @endforeach
                        <td class="px-1.5 py-1.5 text-center font-semibold text-yellow-900 bg-yellow-50 whitespace-nowrap">{{ $counts['present'] }}</td>
                        <td class="px-1.5 py-1.5 text-center font-semibold text-red-700 bg-red-50 whitespace-nowrap">{{ $counts['absent'] }}</td>
                        <td class="px-1.5 py-1.5 text-center font-semibold text-red-800 bg-red-50 whitespace-nowrap">{{ $counts['weekly_off'] }}</td>
                        <td class="px-1.5 py-1.5 text-center font-semibold text-blue-800 bg-blue-50 whitespace-nowrap">{{ $counts['holiday'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 8 + count($matrixDays) }}" class="px-4 py-6 text-center text-slate-500">
                            No attendance records found for the selected BS month.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (! empty($monthHolidays))
        <div class="px-4 sm:px-6 py-2.5 bg-blue-50/60 border-t border-slate-200 text-xs text-slate-700 flex flex-wrap items-center gap-x-4 gap-y-1">
            <span class="font-semibold text-blue-900">Public Holidays ({{ $label }}):</span>
            @foreach ($monthHolidays as $holiday)
                <span class="inline-flex items-center gap-1">
                    <span class="font-semibold text-blue-800">{{ $holiday['date_label'] }}:</span>
                    <span>{{ $holiday['title'] }}</span>
                    @if ($holiday['type_label'] !== 'Public Holiday')
                        <span class="text-[10px] text-slate-500">({{ $holiday['type_label'] }})</span>
                    @endif
                </span>
            @endforeach
        </div>
    @endif
</div>

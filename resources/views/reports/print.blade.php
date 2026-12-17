@extends('layouts.app')

@section('title', 'Attendance Report - '.$label)

@section('content')
    @php
        $bsParams = $bsParams ?? [];
        $actionParams = array_filter(array_merge($bsParams, [
            'mode' => $mode,
            'department_id' => $selectedDepartmentId ?? null,
            'employee_id' => $selectedEmployeeId ?? null,
            'search' => $search ?? '',
            'prepared_by_id' => $preparedById ?? null,
            'approved_by_id' => $approvedById ?? null,
        ]), static fn ($value): bool => $value !== null && $value !== '');

        $csvParams = array_filter(array_merge($bsParams, [
            'mode' => $mode,
            'department_id' => $selectedDepartmentId ?? null,
            'employee_id' => $selectedEmployeeId ?? null,
            'search' => $search ?? '',
        ]), static fn ($value): bool => $value !== null && $value !== '');
    @endphp

    <style>
        .printable {
            font-family: 'Noto Sans Devanagari', 'Nirmala UI', 'Mangal', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        @media print {
            html,
            body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            header,
            footer,
            nav,
            aside {
                display: none !important;
            }

            main {
                padding: 0 !important;
                margin: 0 !important;
            }

            .printable {
                display: block !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            .printable table {
                border-collapse: collapse !important;
                width: 100% !important;
            }

            .printable thead {
                display: table-header-group;
            }

            .printable th,
            .printable td {
                border: 1px solid #475569 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .printable:not(.printable-matrix) th,
            .printable:not(.printable-matrix) td {
                padding: 3px 5px !important;
                font-size: 10px !important;
                white-space: nowrap;
            }

            .printable:not(.printable-matrix) th {
                background: #f1f5f9 !important;
            }

            .printable tr,
            .printable .signatory-block {
                break-inside: avoid;
            }

            .signature-line {
                border-bottom: 1px solid #000;
                height: 28px;
                margin-top: 34px;
                break-inside: avoid;
            }
        }
    </style>

    {{-- Top Action Bar --}}
    <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="flex items-center gap-2">
            <a
                href="{{ route('reports.index', $actionParams) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-slate-700 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back / Cancel</span>
            </a>
            <span class="text-xs text-slate-500 hidden sm:inline">
                Print Preview &mdash; <strong>{{ $label }}</strong>
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('reports.export-csv', $csvParams) }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export CSV</span>
            </a>
            <a
                href="{{ route('reports.export-pdf', $actionParams) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-700 hover:bg-slate-800 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Export PDF</span>
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Print</span>
            </button>
        </div>
    </div>

    <div class="printable {{ in_array($mode, ['monthly', 'yearly'], true) ? 'printable-matrix w-full bg-white border border-slate-200 rounded-xl shadow-sm' : 'max-w-4xl mx-auto bg-white border border-slate-200 rounded-xl shadow-sm' }} px-4 sm:px-6 py-5">
        @if ($mode !== 'daily')
        <div class="mb-4 border-b-2 border-slate-900 pb-3">
            <div class="text-center">
                <div class="text-sm font-bold text-slate-900 uppercase">{{ $office->office_name ?? config('app.name') }}</div>
                <div class="text-xs text-slate-600">{{ $office->address ?? 'Janakpur, Madhesh Province, Nepal' }}</div>
                @if ($office->phone)
                    <div class="text-xs text-slate-600">{{ $office->phone }}</div>
                @endif
            </div>
        </div>

        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900">
                    {{ $mode === 'monthly' ? 'मासिक हाजिरी प्रतिवेदन (Monthly Attendance Report)' : ($mode === 'yearly' ? 'वार्षिक हाजिरी प्रतिवेदन (Yearly Attendance Report)' : 'Attendance Report') }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-600">Period: <span class="font-semibold text-slate-900">{{ $label }}</span></p>
                @if ($search && $mode !== 'yearly')
                    <p class="text-xs text-slate-600">Search: <span class="font-semibold">{{ $search }}</span></p>
                @endif
            </div>
            @if ($mode !== 'yearly')
                <div class="text-xs text-slate-500">
                    Total Employees: <strong class="text-slate-800">{{ \App\Support\BikramSambat::toNepaliDigits(count($rows)) }}</strong>
                </div>
            @endif
        </div>

        @endif
        @if ($mode === 'monthly')
            <div class="mb-6 border border-slate-200 rounded-lg overflow-hidden">
                @include('reports.partials.monthly-matrix', [
                    'matrixDays' => $matrixDays ?? [],
                    'rows' => $rows,
                    'label' => $label,
                    'monthHolidays' => $monthHolidays ?? [],
                ])
            </div>
        @elseif ($mode === 'yearly')
            <div class="mb-6 border border-slate-200 rounded-lg overflow-hidden">
                @include('reports.partials.yearly-matrix', [
                    'yearlyMatrix' => $yearlyMatrix ?? [],
                ])
            </div>
        @elseif ($mode === 'custom')
            <div class="mb-6 border border-slate-200 rounded-lg overflow-hidden">
                @include('reports.partials.monthly-matrix', [
                    'matrixDays' => $matrixDays ?? [],
                    'rows' => $rows,
                    'label' => $customRangeLabel ?? $label,
                    'monthHolidays' => $monthHolidays ?? [],
                ])
            </div>
        @elseif ($mode === 'daily')
            @include('attendance.partials.daily-official-header')
            <div class="overflow-hidden mb-8">
                @include('attendance.partials.daily-table', ['showActions' => false])
            </div>
            {{-- Daily status legend / summary bar --}}
            <div class="px-6 py-3 border-t border-slate-200 bg-slate-50 text-xs sm:text-sm">
                @php
                    $tp = $dailyAttendances->where('status', 'Present')->count();
                    $tl = $dailyAttendances->where('status', 'Late')->count();
                    $ta = $dailyAttendances->where('status', 'Absent')->count();
                    $tw = $dailyAttendances->where('status', 'Weekend')->count();
                    $tleave = $dailyAttendances->whereIn('status', [
                        'Leave', 'Holiday', 'Holiday Present', 'Holiday Present (Incomplete)',
                    ])->count();
                @endphp
                <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-emerald-700 font-semibold"><span class="text-emerald-600">⬤</span> उपस्थित: <strong>{{ $tp }}</strong></span>
                <span class="inline-flex items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-amber-700 font-semibold"><span class="text-amber-600">⬤</span> ढिलो उपस्थित: <strong>{{ $tl }}</strong></span>
                <span class="inline-flex items-center gap-1.5 rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-rose-700 font-semibold"><span class="text-rose-600">⬤</span> अनुपस्थित: <strong>{{ $ta }}</strong></span>
                <span class="inline-flex items-center gap-1.5 rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-indigo-700 font-semibold"><span class="text-indigo-600">⬤</span> सा.बि.: <strong>{{ $tw }}</strong></span>
                <span class="inline-flex items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-blue-700 font-semibold"><span class="text-blue-600">⬤</span> बिदा: <strong>{{ $tleave }}</strong></span>
            </div>
        @else
            <div class="overflow-hidden mb-8">
                <table class="min-w-full divide-y divide-slate-300 text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Sanket No.</th>
                            <th class="px-3 py-2">Device PIN</th>
                            <th class="px-3 py-2">Full Name</th>
                            <th class="px-3 py-2">Post / Designation</th>
                            <th class="px-3 py-2">Department</th>
                            <th class="px-3 py-2 text-center">Present</th>
                            <th class="px-3 py-2 text-center">Late</th>
                            <th class="px-3 py-2 text-center">Absent</th>
                            <th class="px-3 py-2 text-center">Leave</th>
                            <th class="px-3 py-2 text-center">Working Days</th>
                            <th class="px-3 py-2 text-center">Weekend</th>
                            <th class="px-3 py-2 text-center">Holiday</th>
                            <th class="px-3 py-2 text-center">Holiday Present</th>
                            <th class="px-3 py-2 text-right">Late Mins</th>
                            <th class="px-3 py-2 text-right">OT Mins</th>
                            <th class="px-3 py-2 text-right">Worked Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($rows as $row)
                            @php($emp = $row['employee'])
                            <tr>
                                <td class="px-3 py-2 font-mono">{{ $emp->sanket_number ?? '—' }}</td>
                                <td class="px-3 py-2 font-mono font-semibold">{{ $emp->emp_pin }}</td>
                                <td class="px-3 py-2 font-medium">{{ $emp->full_name }}</td>
                                <td class="px-3 py-2">{{ $emp->designation?->title ?? '—' }}</td>
                                <td class="px-3 py-2">{{ $emp->department?->name ?? '—' }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['present_days'] }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['late_days'] }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['absent_days'] }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['leave_days'] }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['working_days'] ?? 0 }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['weekend_days'] ?? 0 }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['holiday_days'] ?? 0 }}</td>
                                <td class="px-3 py-2 text-center">{{ $row['holiday_present_days'] ?? 0 }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ $row['total_late_minutes'] }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ $row['total_overtime_minutes'] }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ $row['total_worked_hours'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" class="px-3 py-4 text-center text-slate-500">No attendance records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <div class="signatory-block mt-8 flex flex-col sm:flex-row gap-8">
            <div class="flex-1">
                <p class="text-xs font-semibold text-slate-700 mb-1">Prepared By (तयार गर्ने)</p>
                <div class="signature-line"></div>
                <p class="text-xs text-slate-600 mt-1">
                    @if ($preparedBy)
                        {{ $preparedBy->full_name }}<br>
                        {{ $preparedBy->designation?->title ?? '—' }} · {{ $preparedBy->sanket_number ?? '—' }}
                    @else
                        ____________________
                    @endif
                </p>
            </div>

            <div class="flex-1">
                <p class="text-xs font-semibold text-slate-700 mb-1">Approved By (स्वीकृत गर्ने)</p>
                <div class="signature-line"></div>
                <p class="text-xs text-slate-600 mt-1">
                    @if ($approvedBy)
                        {{ $approvedBy->full_name }}<br>
                        {{ $approvedBy->designation?->title ?? '—' }} · {{ $approvedBy->sanket_number ?? '—' }}
                    @else
                        ____________________
                    @endif
                </p>
            </div>
        </div>

        <div class="mt-6 pt-3 border-t border-slate-300 text-[10px] text-slate-500 text-center">
            Generated by BioTime Pro &middot; {{ $office->office_name ?? config('app.name') }} &middot; {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime(now()->setTimezone('Asia/Kathmandu'), true, 'H:i') ?? '') }} BS
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', 'Attendance Reports')

@section('content')
    <style>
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

            .report-card {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>

    <div class="no-print mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">
                    {{ $mode === 'monthly' ? 'Monthly Attendance Report' : ($mode === 'yearly' ? 'Yearly Attendance Report' : 'Attendance Reports') }}
                </h1>
                <p class="text-sm text-slate-500">
                    @if ($mode === 'monthly')
                        Nepali BS monthly attendance matrix for <strong class="text-slate-700">{{ $label }}</strong> with print and export actions.
                    @elseif ($mode === 'yearly')
                        Annual Bikram Sambat attendance matrix by employee for <strong class="text-slate-700">{{ $label }}</strong>.
                    @else
                        Multi-period attendance summary with department, search, CSV/PDF export, and printable signatory report.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('reports.print', array_filter(array_merge($bsParams, [
                        'mode' => $mode,
                        'year' => $mode === 'yearly' ? $selectedBsYear : null,
                        'department_id' => $selectedDepartmentId,
                        'employee_id' => $selectedEmployeeId,
                        'search' => $search,
                        'prepared_by_id' => $preparedById,
                        'approved_by_id' => $approvedById,
                    ]))) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Print View</span>
                </a>
                <a
                    href="{{ route('reports.export-csv', array_filter(array_merge($bsParams, [
                        'mode' => $mode,
                        'year' => $mode === 'yearly' ? $selectedBsYear : null,
                        'department_id' => $selectedDepartmentId,
                        'employee_id' => $selectedEmployeeId,
                        'search' => $search,
                    ]))) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Export CSV</span>
                </a>
                <a
                    href="{{ route('reports.export-pdf', array_filter(array_merge($bsParams, [
                        'mode' => $mode,
                        'year' => $mode === 'yearly' ? $selectedBsYear : null,
                        'department_id' => $selectedDepartmentId,
                        'employee_id' => $selectedEmployeeId,
                        'search' => $search,
                        'prepared_by_id' => $preparedById,
                        'approved_by_id' => $approvedById,
                    ]))) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                    onclick="window.open(this.href, '_blank'); return false;"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Export PDF</span>
                </a>
            </div>
        </div>
    </div>

    <div class="report-card bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="no-print px-6 py-4 border-b border-slate-200">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <label for="mode" class="text-xs font-medium text-slate-700 sm:mr-2">Mode</label>
                    <select id="mode" name="mode" onchange="this.form.requestSubmit()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <option value="daily" {{ $mode === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ $mode === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ $mode === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ $mode === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="{{ $mode === 'yearly' ? 'year' : ($mode === 'custom' ? 'bs_start' : 'bs') }}" class="mb-1 block text-xs font-medium text-slate-700">{{ $mode === 'daily' ? 'Date (BS)' : ($mode === 'monthly' ? 'Month (BS)' : ($mode === 'yearly' ? 'BS Year' : 'Start Date (BS)')) }}</label>
                    @if ($mode === 'daily')
                        @include('partials.bs-date-fields', ['prefix' => 'bs', 'bsYear' => $bsYear, 'bsMonth' => $bsMonth, 'bsDay' => $bsDay, 'withMonth' => true, 'showDay' => true, 'useDatePicker' => true])
                    @elseif ($mode === 'monthly')
                        @include('partials.bs-date-fields', ['prefix' => 'bs', 'bsYear' => $bsYear, 'bsMonth' => $bsMonth, 'withMonth' => true, 'showDay' => false, 'useDatePicker' => true])
                    @elseif ($mode === 'yearly')
                        <select id="year" name="year" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @foreach ($bsYears as $year)
                                <option value="{{ $year }}" {{ $selectedBsYear === $year ? 'selected' : '' }}>
                                    {{ \App\Support\BikramSambat::toNepaliDigits($year) }} BS
                                </option>
                            @endforeach
                        </select>
                    @else
                        @include('partials.bs-date-fields', ['prefix' => 'bs_start', 'bsYear' => $bsStart['year'] ?? null, 'bsMonth' => $bsStart['month'] ?? null, 'bsDay' => $bsStart['day'] ?? null, 'withMonth' => true, 'showDay' => true, 'useDatePicker' => true])
                        <span class="text-xs text-slate-400">to</span>
                        @include('partials.bs-date-fields', ['prefix' => 'bs_end', 'bsYear' => $bsEnd['year'] ?? null, 'bsMonth' => $bsEnd['month'] ?? null, 'bsDay' => $bsEnd['day'] ?? null, 'withMonth' => true, 'showDay' => true, 'useDatePicker' => true])
                    @endif
                </div>

                @if ($mode === 'yearly')
                    <div class="flex flex-col gap-1 lg:col-span-2">
                        <label for="employee_id" class="text-xs font-medium text-slate-700">Employee (कर्मचारी)</label>
                        <select id="employee_id" name="employee_id" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="">-- कर्मचारी छान्नुहोस् --</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" {{ (int) $selectedEmployeeId === (int) $employee->id ? 'selected' : '' }}>
                                    {{ $employee->full_name_ne ?? $employee->full_name_en ?? $employee->full_name }}
                                    · PIN {{ $employee->emp_pin }}
                                    @if ($employee->sanket_number)
                                        · Code {{ $employee->sanket_number }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <label for="department_id" class="text-xs font-medium text-slate-700 sm:mr-2">Department</label>
                    <select id="department_id" name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-0">
                        <option value="">All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" {{ $selectedDepartmentId === $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 {{ $mode === 'yearly' ? 'lg:col-span-1' : 'lg:col-span-2' }}">
                    <label for="search" class="text-xs font-medium text-slate-700 sm:mr-2">Search</label>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Name, PIN, or Sanket No..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-0">
                    <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Generate</button>
                </div>
            </form>

            {{-- Signatory dropdowns --}}
            <form method="GET" action="{{ route('reports.index') }}" class="mt-4 pt-3 border-t border-slate-200 flex flex-wrap items-end gap-3 bg-slate-50/70 -mx-6 px-6 pb-1">
                <input type="hidden" name="mode" value="{{ $mode }}">
                @foreach ($bsParams as $bsKey => $bsValue)
                    <input type="hidden" name="{{ $bsKey }}" value="{{ $bsValue }}">
                @endforeach
                <input type="hidden" name="department_id" value="{{ $selectedDepartmentId ?? '' }}">
                <input type="hidden" name="search" value="{{ $search }}">
                @if ($mode === 'yearly')
                    <input type="hidden" name="year" value="{{ $selectedBsYear }}">
                    <input type="hidden" name="employee_id" value="{{ $selectedEmployeeId ?? '' }}">
                @endif

                <div class="flex flex-col gap-1 min-w-[200px] flex-1">
                    <label class="text-xs font-medium text-slate-700">Prepared By (तयार गर्ने)</label>
                    <select name="prepared_by_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full">
                        <option value="">— Select —</option>
                        @foreach ($signatoryEmployees as $employee)
                            <option value="{{ $employee->id }}" {{ $preparedById == $employee->id ? 'selected' : '' }}>
                                {{ $employee->full_name }} · {{ $employee->designation?->title ?? '—' }} · {{ $employee->sanket_number ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1 min-w-[200px] flex-1">
                    <label class="text-xs font-medium text-slate-700">Approved By (स्वीकृत गर्ने)</label>
                    <select name="approved_by_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full">
                        <option value="">— Select —</option>
                        @foreach ($signatoryEmployees as $employee)
                            <option value="{{ $employee->id }}" {{ $approvedById == $employee->id ? 'selected' : '' }}>
                                {{ $employee->full_name }} · {{ $employee->designation?->title ?? '—' }} · {{ $employee->sanket_number ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-1.5 text-sm font-medium text-white">Update Signatories</button>
                </div>
            </form>
        </div>

        @if ($mode === 'monthly')
            <div class="hidden print:block px-4 py-2 border-b-2 border-slate-900 text-center">
                <div class="text-sm font-bold text-slate-900 uppercase">{{ $officeSetting->office_name ?? config('app.name') }}</div>
                <div class="text-xs text-slate-600">{{ $officeSetting->address ?? '' }}</div>
                <div class="text-xs font-semibold text-slate-800 mt-1">मासिक हाजिरी प्रतिवेदन (Monthly Attendance Report) &mdash; {{ $label }}</div>
            </div>

            @include('reports.partials.monthly-matrix', [
                'matrixDays' => $matrixDays,
                'rows' => $rows,
                'label' => $label,
                'monthHolidays' => $monthHolidays,
            ])
        @elseif ($mode === 'yearly')
            <div class="hidden print:block px-4 py-2 border-b-2 border-slate-900 text-center">
                <div class="text-sm font-bold text-slate-900 uppercase">{{ $office->office_name ?? config('app.name') }}</div>
                <div class="text-xs text-slate-600">{{ $office->address ?? '' }}</div>
                <div class="text-xs font-semibold text-slate-800 mt-1">वार्षिक हाजिरी प्रतिवेदन (Yearly Attendance Report) &mdash; {{ $label }}</div>
            </div>

            @include('reports.partials.yearly-matrix', [
                'yearlyMatrix' => $yearlyMatrix ?? [],
            ])
        @elseif ($mode === 'custom')
            <div class="hidden print:block px-4 py-2 border-b-2 border-slate-900 text-center">
                <div class="text-sm font-bold text-slate-900 uppercase">{{ $office->office_name ?? config('app.name') }}</div>
                <div class="text-xs text-slate-600">{{ $office->address ?? '' }}</div>
                <div class="text-xs font-semibold text-slate-800 mt-1">कस्टम मिति हाजिरी प्रतिवेदन (Custom Attendance Report) &mdash; {{ $customRangeLabel }}</div>
            </div>

            @include('reports.partials.monthly-matrix', [
                'matrixDays' => $matrixDays,
                'rows' => $rows,
                'label' => $customRangeLabel ?? $label,
                'monthHolidays' => $monthHolidays,
            ])

@elseif ($mode === 'daily')
            <div class="report-card bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="no-print px-6 py-4 border-b border-slate-200">
                    @include('attendance.partials.daily-official-header')
                </div>
                <div class="px-4 sm:px-6 py-4 overflow-x-auto">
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
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2 whitespace-nowrap">Sanket No.</th>
                            <th class="px-3 py-2 whitespace-nowrap">Device PIN</th>
                            <th class="px-3 py-2 whitespace-nowrap">Full Name</th>
                            <th class="px-3 py-2 whitespace-nowrap">Post / Designation</th>
                            <th class="px-3 py-2 whitespace-nowrap">Department</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Present</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Late</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Absent</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Leave</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Working Days</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Weekend</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Holiday</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Holiday Present</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">Late Mins</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">OT Mins</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">Worked Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($rows as $row)
                            @php($emp = $row['employee'])
                            <tr>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-mono text-slate-600 whitespace-nowrap">{{ $emp->sanket_number ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-mono font-medium text-slate-900 whitespace-nowrap">{{ $emp->emp_pin }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-medium text-slate-900 whitespace-nowrap">{{ $emp->full_name }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $emp->designation?->title ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $emp->department?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-emerald-700 whitespace-nowrap">{{ $row['present_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-amber-600 whitespace-nowrap">{{ $row['late_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-rose-600 whitespace-nowrap">{{ $row['absent_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-sky-600 whitespace-nowrap">{{ $row['leave_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-slate-700 whitespace-nowrap">{{ $row['working_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-indigo-700 whitespace-nowrap">{{ $row['weekend_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-purple-700 whitespace-nowrap">{{ $row['holiday_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-purple-700 whitespace-nowrap">{{ $row['holiday_present_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-right font-medium text-slate-700 whitespace-nowrap">{{ $row['total_late_minutes'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-right font-medium text-slate-700 whitespace-nowrap">{{ $row['total_overtime_minutes'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $row['total_worked_hours'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" class="px-3 py-2 text-center text-slate-500 whitespace-nowrap">No attendance records found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-6 py-3 border-t border-slate-200 text-xs text-slate-500">
            Period: <strong>{{ $label }}</strong>
            @if ($search)
                · Search: <strong>{{ $search }}</strong>
            @endif
            @if ($selectedDepartmentId)
                · Department filter applied
            @endif
        </div>
    </div>
@endsection

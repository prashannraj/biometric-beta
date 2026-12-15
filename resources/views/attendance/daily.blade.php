@extends('layouts.app')

@section('title', 'Daily Attendance')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daily Attendance Report</h1>
            <p class="text-sm text-slate-500">Attendance summary calculated for {{ \App\Support\BikramSambat::toNepaliDigits($selectedDateLabel) }} (BS).</p>
        </div>
        <a
            href="{{ route('attendance.export', array_filter(['bs_date' => $bsDate])) }}"
            class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
        >
            Export Daily CSV
        </a>
    </div>

    @can('edit_attendance')
        <div class="mt-4 rounded-lg border border-slate-200 bg-white" x-data="{ open: {{ $errors->has('csv_file') || $errors->has('bs_year') || $errors->has('bs_month') ? 'true' : 'false' }} }">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-6 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Monthly Attendance CSV Import</h2>
                    <p class="text-xs text-slate-500">
                        Each row represents one attendance date; fill in its BS day before importing. Columns include <span class="font-mono">Employee PIN</span>, <span class="font-mono">Day (BS)</span>, <span class="font-mono">Month (BS)</span>, <span class="font-mono">Year (BS)</span>, <span class="font-mono">First In</span>, <span class="font-mono">Last Out</span>, <span class="font-mono">Status</span>, and optional monthly day counts and minute columns.
                    </p>
                </div>
                <button
                    type="button"
                    @click="open = !open"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition"
                    x-text="open ? 'Cancel' : 'Import CSV'"
                ></button>
            </div>
            <form
                x-cloak
                x-show="open"
                method="POST"
                action="{{ route('attendance.import-csv') }}"
                enctype="multipart/form-data"
                class="px-6 pb-5 grid grid-cols-1 sm:grid-cols-3 gap-4"
            >
                @csrf
                <div>
                    <label for="bs_year" class="block text-xs font-medium text-slate-700 mb-1">Target Month (BS)</label>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="bs_year" name="bs_year" required onchange="document.getElementById('csv-template-bs-year').value = this.value" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @for ($year = \App\Support\BikramSambat::MAX_YEAR; $year >= \App\Support\BikramSambat::MIN_YEAR; $year--)
                                <option value="{{ $year }}" @selected((int) old('bs_year', $bsYear) === $year)>{{ \App\Support\BikramSambat::toNepaliDigits((string) $year) }}</option>
                            @endfor
                        </select>
                        <select id="bs_month" name="bs_month" aria-label="Target BS month" required onchange="document.getElementById('csv-template-bs-month').value = this.value" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (\App\Support\BikramSambat::MONTHS_NE as $index => $monthName)
                                <option value="{{ $index + 1 }}" @selected((int) old('bs_month', $bsMonth) === $index + 1)>{{ $monthName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="csv_file" class="block text-xs font-medium text-slate-700 mb-1">CSV File</label>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full sm:w-auto rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition">
                        Upload &amp; Import
                    </button>
                </div>
            </form>
        </div>
    @endcan

    @can('edit_attendance')
        <div class="mt-3 mb-4 flex items-center gap-4">
            <a
                href="{{ route('attendance.create') }}"
                class="inline-flex items-center rounded-lg bg-slate-600 hover:bg-slate-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition"
            >
                ➕ Add Attendance Record
            </a>
            <form
                method="GET"
                action="{{ route('attendance.csv-template') }}"
                onsubmit="document.getElementById('csv-template-bs-year').value = document.getElementById('bs_year').value; document.getElementById('csv-template-bs-month').value = document.getElementById('bs_month').value"
            >
                <input id="csv-template-bs-year" type="hidden" name="bs_year" value="{{ old('bs_year', $bsYear) }}">
                <input id="csv-template-bs-month" type="hidden" name="bs_month" value="{{ old('bs_month', $bsMonth) }}">
                <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition">
                    📥 Download CSV Template
                </button>
            </form>
        </div>
    @endcan

    <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white mt-4">
        <div class="px-6 py-4 border-b border-slate-200">
            <form method="GET" action="{{ route('attendance.daily') }}" class="flex flex-wrap items-center gap-3">
                @include('partials.bs-date-fields', ['prefix' => 'bs', 'bsDate' => $bsDate, 'withMonth' => true, 'showDay' => true])
                <select name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)
                            >{{ $department->name }}</option
                        >
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)
                            >{{ $status->value }}</option
                        >
                    @endforeach
                </select>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, PIN, or Sanket No..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-0"
                >
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Filter</button>
            </form>
        </div>
        <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm whitespace-nowrap">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">PIN / Sanket</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Employee</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Department / Post</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">First In</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Last Out</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Late</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Early Leave</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Overtime</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Worked</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap text-right">Status</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($dailyAttendances as $record)
                        @php
                            $badgeClass = match ($record->status->value) {
                                'Present' => 'bg-emerald-50 text-emerald-700',
                                'Late' => 'bg-amber-50 text-amber-700',
                                'Leave' => 'bg-sky-50 text-sky-700',
                                'Holiday', 'Holiday Present', 'Holiday Present (Incomplete)' => 'bg-purple-50 text-purple-700',
                                'Weekend' => 'bg-indigo-50 text-indigo-700',
                                default => 'bg-rose-50 text-rose-700',
                            };
                            $statusLabel = $record->status->value;
                            if (in_array($record->status, [
                                \App\Enums\AttendanceStatus::Holiday,
                                \App\Enums\AttendanceStatus::HolidayPresent,
                                \App\Enums\AttendanceStatus::HolidayPresentIncomplete,
                            ], true) && isset($holidayTitles[$record->employee_id])) {
                                $statusLabel .= ' — '.$holidayTitles[$record->employee_id];
                            }
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono">
                                <div class="font-medium text-slate-900">{{ $record->employee?->emp_pin ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $record->employee?->sanket_number ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $record->employee?->full_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                <div>{{ $record->employee?->department?->name ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $record->employee?->designation?->title ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $record->first_in ? \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime($record->first_in, true, 'H:i') ?? '') : '—' }}</td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $record->last_out ? \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime($record->last_out, true, 'H:i') ?? '') : '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->late_minutes }}m</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->early_leave_minutes }}m</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->overtime_minutes }}m</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $record->worked_minutes }}m</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('edit_attendance')
                                    <a
                                        href="{{ route('attendance.edit', $record) }}"
                                        class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 transition"
                                    >
                                        Edit
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-8 text-center text-slate-500">No daily attendance records found for {{ \App\Support\BikramSambat::toNepaliDigits($selectedDateLabel) }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Daily Attendance')

@section('content')
    @php
        $dailyFilterParams = array_filter([
            'bs_date' => $bsDate,
            'department_id' => $selectedDepartmentId,
            'status' => $selectedStatus,
            'search' => $search,
        ], static fn ($value): bool => $value !== null && $value !== '');
    @endphp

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

            .daily-report-card {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                margin-top: 0 !important;
            }
        }
    </style>

    <div class="no-print mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daily Attendance Report</h1>
            <p class="text-sm text-slate-500">Attendance summary calculated for {{ \App\Support\BikramSambat::toNepaliDigits($selectedDateLabel) }} (BS).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('attendance.daily.print', $dailyFilterParams) }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Print View</span>
            </a>
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Print</span>
            </button>
            <a
                href="{{ route('attendance.export', $dailyFilterParams) }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Daily CSV</span>
            </a>
        </div>
    </div>

    @can('edit_attendance')
        <div class="no-print mt-4 rounded-lg border border-slate-200 bg-white" x-data="{ open: {{ $errors->has('csv_file') || $errors->has('bs_year') || $errors->has('bs_month') ? 'true' : 'false' }} }">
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
        <div class="no-print mt-3 mb-4 flex flex-wrap items-center gap-4">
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

    <div class="daily-report-card w-full rounded-xl border border-slate-200 bg-white mt-4 shadow-sm overflow-hidden">
        <div class="no-print px-6 py-4 border-b border-slate-200 bg-slate-50/70">
            <form method="GET" action="{{ route('attendance.daily') }}" class="flex flex-wrap items-center gap-3">
                @include('partials.bs-date-fields', ['prefix' => 'bs', 'bsDate' => $bsDate, 'withMonth' => true, 'showDay' => true])
                <select name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full sm:w-auto sm:min-w-[180px]">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full sm:w-auto sm:min-w-[160px]">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, PIN, or Sanket No..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-[180px]"
                >
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Filter</button>
            </form>
        </div>

        <div class="p-4 sm:p-6">
            @include('attendance.partials.daily-official-header')
            @include('attendance.partials.daily-table', ['showActions' => true])
        </div>
    </div>
@endsection

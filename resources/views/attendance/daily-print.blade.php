@extends('layouts.app')

@section('title', 'Daily Attendance Print - '.($bsDate ?? $selectedDate))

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
        .printable-daily {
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

            .printable-daily {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            .printable-daily tr,
            .printable-daily .signatory-block {
                break-inside: avoid;
            }

            .signature-line {
                border-bottom: 1px solid #0f172a;
                height: 28px;
                margin-top: 32px;
                break-inside: avoid;
            }
        }
    </style>

    {{-- Top Print / Export / Back Controls --}}
    <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-sm">
        <div class="flex items-center gap-2">
            <a
                href="{{ route('attendance.daily', $dailyFilterParams) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-slate-700 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back / Cancel</span>
            </a>
            <span class="text-xs text-slate-500 hidden sm:inline">
                Daily Print Preview &mdash; <strong>{{ $bsDate ?? $selectedDate }} BS</strong>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('attendance.export', $dailyFilterParams) }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export CSV</span>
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

    <div class="printable-daily w-full bg-white border border-slate-200 rounded-xl shadow-sm p-5 sm:p-6">
        @include('attendance.partials.daily-official-header')
        @include('attendance.partials.daily-table', ['showActions' => false])

        <div class="signatory-block mt-8 grid grid-cols-1 sm:grid-cols-2 gap-8">
            <div>
                <p class="text-xs font-semibold text-slate-700 mb-1">Prepared By (तयार गर्ने)</p>
                <div class="signature-line border-b border-slate-900 h-8 mt-6"></div>
                <p class="text-xs text-slate-500 mt-1">Name, Designation &amp; Signature</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-700 mb-1">Approved By (स्वीकृत गर्ने)</p>
                <div class="signature-line border-b border-slate-900 h-8 mt-6"></div>
                <p class="text-xs text-slate-500 mt-1">Name, Designation &amp; Signature</p>
            </div>
        </div>

        <div class="mt-6 pt-3 border-t border-slate-200 text-[10px] text-slate-500 text-center">
            Generated by BioTime Pro &middot; {{ $office->office_name ?? config('app.name') }} &middot; {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime(now()->setTimezone('Asia/Kathmandu'), true, 'H:i') ?? '') }} BS
        </div>
    </div>
@endsection

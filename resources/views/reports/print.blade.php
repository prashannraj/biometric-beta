@extends('layouts.app')

@section('title', 'Attendance Report - '.$label)

@section('content')
    <style>
        .printable {
            font-family: 'Noto Sans Devanagari', 'Nirmala UI', 'Mangal', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        @page {
            size: landscape;
            margin: 12mm;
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

            .printable {
                display: block !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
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
                border: 1px solid #999 !important;
                padding: 3px 5px !important;
                font-size: 10px !important;
                white-space: nowrap;
            }

            .printable th {
                background: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .printable tr,
            .printable .signatory-block {
                break-inside: avoid;
            }

            .signature-line {
                border-bottom: 1px solid #000;
                height: 30px;
                margin-top: 42px;
                break-inside: avoid;
            }
        }
    </style>

    <div class="printable max-w-4xl mx-auto px-4 py-6">
        <div class="mb-8 border-b-2 border-slate-900 pb-4">
            <div class="text-center">
                <div class="text-sm font-bold text-slate-900 uppercase">{{ $office->office_name ?? config('app.name') }}</div>
                <div class="text-xs text-slate-600">{{ $office->address ?? 'Janakpur, Madhesh Province, Nepal' }}</div>
                @if ($office->phone)
                    <div class="text-xs text-slate-600">{{ $office->phone }}</div>
                @endif
            </div>
        </div>

        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Attendance Report</h2>
            <p class="text-sm text-slate-600">Period: <span class="font-semibold">{{ $label }}</span></p>
            @if ($search)
                <p class="text-sm text-slate-600">Search: <span class="font-semibold">{{ $search }}</span></p>
            @endif
        </div>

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

        <div class="signatory-block mt-10 flex flex-col sm:flex-row gap-8">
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

        <div class="mt-8 pt-4 border-t border-slate-300 text-[10px] text-slate-500 text-center">
            Generated by BioTime Pro &middot; {{ $office->office_name ?? config('app.name') }} &middot; {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime(now()->setTimezone('Asia/Kathmandu'), true, 'H:i') ?? '') }} BS
        </div>
    </div>

    <div class="no-print mt-6 flex justify-center">
        <button onclick="window.print()" class="px-6 py-2 bg-slate-900 text-white rounded-lg text-sm font-medium hover:bg-slate-800">
            Print Report
        </button>
    </div>
@endsection
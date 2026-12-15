<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attendance Report - {{ $label }}</title>
    <?php $npFontRegular = str_replace('\\', '/', storage_path('fonts/NotoSansDevanagari-Regular.ttf')); ?>
    <?php $npFontBold = str_replace('\\', '/', storage_path('fonts/NotoSansDevanagari-Bold.ttf')); ?>
    <style>
        @font-face {
            font-family: 'NotoSansDevanagari';
            font-style: normal;
            font-weight: normal;
            src: url("<?php echo $npFontRegular; ?>") format("truetype");
        }
        @font-face {
            font-family: 'NotoSansDevanagari';
            font-style: normal;
            font-weight: bold;
            src: url("<?php echo $npFontBold; ?>") format("truetype");
        }
        @page { size: A4 landscape; margin: 12mm; }
        * {
            box-sizing: border-box;
            font-family: 'DejaVu Sans', 'NotoSansDevanagari', sans-serif;
        }
        body {
            font-family: 'DejaVu Sans', 'NotoSansDevanagari', sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .np { font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        .page { padding: 0; }
        .office { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .office h1 { font-size: 16px; margin: 0 0 3px 0; color: #0f172a; text-transform: uppercase; }
        .office p { margin: 1px 0; color: #475569; font-size: 9px; }
        .meta { width: 100%; margin-bottom: 12px; }
        .meta td { font-size: 10px; color: #334155; padding: 1px 0; }
        .meta .right { text-align: right; color: #64748b; }
        .report-title { font-size: 13px; font-weight: bold; color: #0f172a; margin: 0 0 2px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.data th {
            background: #f1f5f9;
            color: #475569;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        table.data td { font-size: 8.5px; padding: 4px 6px; border: 1px solid #cbd5e1; color: #334155; }
        /* Ensure the Devanagari font is available for every table cell (designation, names, ...). */
        table.data th,
        table.data td,
        table.signatories td { font-family: 'DejaVu Sans', 'NotoSansDevanagari', sans-serif; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .name-np { color: #475569; font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        table.signatories { width: 100%; margin-top: 30px; }
        table.signatories td { width: 50%; vertical-align: bottom; padding-top: 34px; font-size: 9px; color: #334155; }
        .sig-label { font-weight: bold; color: #334155; }
        .sig-line { border-top: 1px solid #0f172a; width: 85%; margin-bottom: 3px; }
        .sig-detail { color: #64748b; }
        .footer { margin-top: 18px; border-top: 1px solid #cbd5e1; padding-top: 6px; text-align: center; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <?php
        // Normalise every string to valid UTF-8 so DomPDF never renders missing-glyph boxes.
        $u = static fn ($value): string => $value === null || $value === ''
            ? ''
            : mb_convert_encoding((string) $value, 'UTF-8', 'UTF-8');
    ?>
    <div class="page">
        <div class="office">
            <h1>{{ $office->office_name ?? config('app.name') }}</h1>
            <p>{{ $office->address ?? '' }}</p>
            @if (! empty($office->phone))
                <p>{{ $office->phone }}</p>
            @endif
        </div>

        <table class="meta">
            <tr>
                <td>
                    <div class="report-title">Attendance Report</div>
                    <div>Period: <strong>{{ $label }}</strong></div>
                    @if (! empty($search))
                        <div>Search: <strong>{{ $search }}</strong></div>
                    @endif
                </td>
                <td class="right">
                    <div>Generated: {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime(now()->setTimezone('Asia/Kathmandu'), true, 'H:i') ?? '') }} BS</div>
                    <div>Employees: {{ count($rows) }}</div>
                </td>
            </tr>
        </table>

        <table class="data">
            <thead>
                <tr>
                    <th>Sanket No.</th>
                    <th>Device PIN</th>
                    <th>Full Name (EN)</th>
                    <th>Full Name (<span class="np">नेपाली</span>)</th>
                    <th>Post / Designation</th>
                    <th>Department</th>
                    <th class="text-center">Present</th>
                    <th class="text-center">Late</th>
                    <th class="text-center">Absent</th>
                    <th class="text-center">Leave</th>
                    <th class="text-center">Working Days</th>
                    <th class="text-center">Weekend</th>
                    <th class="text-center">Holiday</th>
                    <th class="text-center">Holiday Present</th>
                    <th class="text-right">Late Mins</th>
                    <th class="text-right">OT Mins</th>
                    <th class="text-right">Worked Hours</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <?php $emp = $row['employee']; ?>
                    <tr>
                        <td>{{ $u($emp->sanket_number ?? '—') }}</td>
                        <td>{{ $u($emp->emp_pin) }}</td>
                        <td>{{ $u($emp->full_name_en ?? $emp->full_name) }}</td>
                        <td class="name-np">{{ $u($emp->full_name_ne ?? '—') }}</td>
                        <td>{{ $u($emp->designation?->title ?? '—') }}</td>
                        <td>{{ $u($emp->department?->name ?? '—') }}</td>
                        <td class="text-center">{{ $row['present_days'] }}</td>
                        <td class="text-center">{{ $row['late_days'] }}</td>
                        <td class="text-center">{{ $row['absent_days'] }}</td>
                        <td class="text-center">{{ $row['leave_days'] }}</td>
                        <td class="text-center">{{ $row['working_days'] ?? 0 }}</td>
                        <td class="text-center">{{ $row['weekend_days'] ?? 0 }}</td>
                        <td class="text-center">{{ $row['holiday_days'] ?? 0 }}</td>
                        <td class="text-center">{{ $row['holiday_present_days'] ?? 0 }}</td>
                        <td class="text-right">{{ $row['total_late_minutes'] }}</td>
                        <td class="text-right">{{ $row['total_overtime_minutes'] }}</td>
                        <td class="text-right">{{ $row['total_worked_hours'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="text-center">No attendance records found for the selected period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="signatories">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">Prepared By <span class="np">(तयार गर्ने)</span></div>
                    @if ($preparedBy)
                        <div>{{ $u($preparedBy->display_name) }}</div>
                        <div class="sig-detail">{{ $u($preparedBy->designation?->title ?? '—') }} · {{ $u($preparedBy->sanket_number ?? '—') }}</div>
                    @else
                        <div class="sig-detail">____________________</div>
                    @endif
                </td>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">Approved By <span class="np">(स्वीकृत गर्ने)</span></div>
                    @if ($approvedBy)
                        <div>{{ $u($approvedBy->display_name) }}</div>
                        <div class="sig-detail">{{ $u($approvedBy->designation?->title ?? '—') }} · {{ $u($approvedBy->sanket_number ?? '—') }}</div>
                    @else
                        <div class="sig-detail">____________________</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="footer">
            Generated by BioTime Pro Cloud
        </div>
    </div>
</body>
</html>

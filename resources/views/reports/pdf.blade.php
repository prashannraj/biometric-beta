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
        table.matrix th { font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; font-size: 6.8px; padding: 3px 2px; text-align: center; text-transform: none; letter-spacing: 0; line-height: 1.15; }
        table.matrix th.left-col { text-align: left; padding: 3px 4px; font-family: 'DejaVu Sans', 'NotoSansDevanagari', sans-serif; }
        table.matrix td { font-size: 7px; padding: 2.5px 2px; border: 1px solid #94a3b8; }
        table.matrix td.left-col { padding: 2.5px 4px; }
        table.matrix td.cell-present, .badge-present { background: #fef08a !important; color: #713f12 !important; font-weight: bold; font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        table.matrix td.cell-absent, .badge-absent { background: #fee2e2 !important; color: #b91c1c !important; font-weight: bold; font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        table.matrix td.cell-weekly-off, .badge-weekly-off { background: #fecaca !important; color: #991b1b !important; font-weight: bold; font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        table.matrix td.cell-holiday, .badge-holiday { background: #dbeafe !important; color: #1e40af !important; font-weight: bold; font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        table.matrix td.cell-disabled { background: #f8fafc !important; color: #94a3b8 !important; font-family: 'NotoSansDevanagari', 'DejaVu Sans', sans-serif; }
        .legend-bar { margin-bottom: 8px; padding: 4px 6px; background: #f8fafc; border: 1px solid #cbd5e1; font-size: 7.5px; }
        .legend-item { display: inline-block; margin-right: 10px; padding: 1px 4px; border: 1px solid #cbd5e1; }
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
                    @if ($mode !== 'yearly')
                        <div>Employees: {{ count($rows) }}</div>
                    @endif
                </td>
            </tr>
        </table>

        @if ($mode === 'yearly' && ! empty($yearlyMatrix) && ! empty($yearlyMatrix['employee']))
            <?php
                $yEmp = $yearlyMatrix['employee'];
                $yTotals = $yearlyMatrix['totals'] ?? ['present' => 0, 'absent' => 0, 'weekly_off' => 0, 'holiday' => 0];
            ?>
            <div class="legend-bar">
                <div class="np" style="font-size: 10px; font-weight: bold; color: #0f172a; margin-bottom: 3px;">
                    {{ $u($yearlyMatrix['heading']) }}
                </div>
                <div style="margin-bottom: 5px; font-size: 8px; color: #334155;">
                    <strong>Employee:</strong> {{ $u($yEmp->full_name_en ?? $yEmp->full_name) }}
                    @if (! empty($yEmp->full_name_ne))
                        (<span class="np">{{ $u($yEmp->full_name_ne) }}</span>)
                    @endif
                    &nbsp;|&nbsp; <strong>PIN / Sanket:</strong> {{ $u($yEmp->sanket_number ? $yEmp->sanket_number.' / '.$yEmp->emp_pin : $yEmp->emp_pin) }}
                    &nbsp;|&nbsp; <strong>Designation:</strong> {{ $u($yEmp->designation?->title ?? '—') }}
                    &nbsp;|&nbsp; <strong>Department:</strong> {{ $u($yEmp->department?->name ?? '—') }}
                </div>
                <strong>Legend (<span class="np">संकेत</span>):</strong>
                <span class="legend-item badge-present">हा = Present</span>
                <span class="legend-item badge-absent">अनु = Absent</span>
                <span class="legend-item badge-weekly-off">सा.बि. = Weekly Off</span>
                <span class="legend-item badge-holiday">बिदा = Holiday / Leave</span>
            </div>

            <table class="data matrix">
                <thead>
                    <tr>
                        <th class="left-col np" style="width: 48px;">महिना</th>
                        @for ($d = 1; $d <= 32; $d++)
                            <th style="width: 17px;">{{ \App\Support\BikramSambat::toNepaliDigits($d) }}</th>
                        @endfor
                        <th class="badge-present" style="width: 18px;">हा</th>
                        <th class="badge-absent" style="width: 18px;">अनु</th>
                        <th class="badge-weekly-off" style="width: 22px;">सा.बि.</th>
                        <th class="badge-holiday" style="width: 18px;">बिदा</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($yearlyMatrix['months'] as $monthRow)
                        <?php $mCounts = $monthRow['counts']; ?>
                        <tr>
                            <td class="left-col np" style="font-weight: bold;">{{ $u($monthRow['month_name']) }}</td>
                            @for ($d = 1; $d <= 32; $d++)
                                <?php
                                    $cell = $monthRow['days'][$d] ?? ['code' => '—', 'type' => 'disabled'];
                                    $cellClass = match ($cell['type']) {
                                        'present' => 'cell-present',
                                        'weekly_off' => 'cell-weekly-off',
                                        'holiday' => 'cell-holiday',
                                        'absent' => 'cell-absent',
                                        default => 'cell-disabled',
                                    };
                                ?>
                                <td class="text-center {{ $cellClass }}">{{ $cell['code'] }}</td>
                            @endfor
                            <td class="text-center">{{ $mCounts['present'] }}</td>
                            <td class="text-center">{{ $mCounts['absent'] }}</td>
                            <td class="text-center">{{ $mCounts['weekly_off'] }}</td>
                            <td class="text-center">{{ $mCounts['holiday'] }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="33" class="text-right np" style="font-weight: bold; background: #f1f5f9;">
                            वार्षिक जम्मा (Annual Totals):
                        </td>
                        <td class="text-center cell-present">{{ $yTotals['present'] }}</td>
                        <td class="text-center cell-absent">{{ $yTotals['absent'] }}</td>
                        <td class="text-center cell-weekly-off">{{ $yTotals['weekly_off'] }}</td>
                        <td class="text-center cell-holiday">{{ $yTotals['holiday'] }}</td>
                    </tr>
                </tbody>
            </table>
        @elseif (($mode === 'monthly' || $mode === 'custom') && ! empty($matrixDays))
            <div class="legend-bar">
                <strong>Legend (<span class="np">संकेत</span>):</strong>
                <span class="legend-item badge-present">हा = Present</span>
                <span class="legend-item badge-absent">अनु = Absent</span>
                <span class="legend-item badge-weekly-off">सा.बि. = Weekly Off</span>
                <span class="legend-item badge-holiday">बिदा = Public Holiday</span>
            </div>

            <table class="data matrix">
                <thead>
                    <tr>
                        <th class="left-col" style="width: 18px;">#</th>
                        <th class="left-col">Code / PIN</th>
                        <th class="left-col">Employee Name</th>
                        <th class="left-col">Designation</th>
                        @foreach ($matrixDays as $day)
                            <th style="width: 17px; {{ ! empty($day['is_weekly_off']) ? 'background: #fee2e2; color: #991b1b;' : '' }}">{{ $day['header_label'] }}</th>
                        @endforeach
                        <th class="badge-present" style="width: 17px;">हा</th>
                        <th class="badge-absent" style="width: 17px;">अनु</th>
                        <th class="badge-weekly-off" style="width: 20px;">सा.बि.</th>
                        <th class="badge-holiday" style="width: 17px;">बिदा</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $row)
                        <?php
                            $emp = $row['employee'];
                            $dailyCells = $row['daily_cells'] ?? [];
                            $counts = $row['matrix_counts'] ?? ['present' => 0, 'absent' => 0, 'weekly_off' => 0, 'holiday' => 0];
                            $empCode = $emp->sanket_number ? $emp->sanket_number.' / '.$emp->emp_pin : $emp->emp_pin;
                        ?>
                        <tr>
                            <td class="left-col text-center">{{ $index + 1 }}</td>
                            <td class="left-col">{{ $u($empCode) }}</td>
                            <td class="left-col">
                                {{ $u($emp->full_name_en ?? $emp->full_name) }}
                                @if (! empty($emp->full_name_ne))
                                    <div class="name-np">{{ $u($emp->full_name_ne) }}</div>
                                @endif
                            </td>
                            <td class="left-col">{{ $u($emp->designation?->title ?? '—') }}</td>
                            @foreach ($matrixDays as $day)
                                <?php
                                    $cell = $dailyCells[$day['ad_date']] ?? ['code' => 'अनु', 'type' => 'absent'];
                                    $cellClass = match ($cell['type']) {
                                        'present' => 'cell-present',
                                        'weekly_off' => 'cell-weekly-off',
                                        'holiday' => 'cell-holiday',
                                        default => 'cell-absent',
                                    };
                                ?>
                                <td class="text-center {{ $cellClass }}">{{ $cell['code'] }}</td>
                            @endforeach
                            <td class="text-center">{{ $counts['present'] }}</td>
                            <td class="text-center">{{ $counts['absent'] }}</td>
                            <td class="text-center">{{ $counts['weekly_off'] }}</td>
                            <td class="text-center">{{ $counts['holiday'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 8 + count($matrixDays) }}" class="text-center">No attendance records found for the selected period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @elseif ($mode === 'daily' && isset($dailyAttendances))
            {{-- Nepali Daily Attendance table for PDF export --}}
            <table class="data">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 6%;">क्र.सं.</th>
                        <th style="width: 12%;">क.संकेत नं.</th>
                        <th style="width: 20%;">कर्मचारीको नाम</th>
                        <th style="width: 16%;">पद</th>
                        <th class="text-center" style="width: 11%;">मिति (BS)</th>
                        <th class="text-center" style="width: 9%;">आउने समय</th>
                        <th class="text-center" style="width: 9%;">आएको समय</th>
                        <th class="text-center" style="width: 8%;">ढिलो आएको</th>
                        <th class="text-center" style="width: 9%;">जाने समय</th>
                        <th class="text-center" style="width: 9%;">गएको समय</th>
                        <th class="text-center" style="width: 9%;">छिटो गएको</th>
                        <th class="text-center" style="width: 11%;">अवस्था</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $__statusNepali = [
                            'Present' => 'उपस्थित',
                            'Late' => 'ढिलो उपस्थित',
                            'Leave' => 'बिदा',
                            'Holiday' => 'बिदा',
                            'Holiday Present' => 'बिदा',
                            'Holiday Present (Incomplete)' => 'बिदा',
                            'Weekend' => 'सा.बि.',
                            'Absent' => 'अनुपस्थित',
                        ];
                        $__badgeClass = [
                            'Present' => 'badge-present',
                            'Late' => 'badge-present',
                            'Leave' => 'badge-holiday',
                            'Holiday' => 'badge-holiday',
                            'Holiday Present' => 'badge-holiday',
                            'Holiday Present (Incomplete)' => 'badge-holiday',
                            'Weekend' => 'badge-weekly-off',
                            'Absent' => 'badge-absent',
                        ];
                    @endphp
                    @forelse ($dailyAttendances as $index => $record)
                        @php
                            $emp = $record->employee;
                            $shift = $emp?->shift;
                            $recordBsDate = $record->attendance_date
                                ? (\App\Support\BikramSambat::toBsString($record->attendance_date) ?? $bsDate)
                                : $bsDate;
                            $expectedIn = $shift?->start_time ? substr($shift->start_time, 0, 5) : '—';
                            $expectedOut = $shift?->end_time ? substr($shift->end_time, 0, 5) : '—';
                            $actualIn = $record->first_in ? $record->first_in->format('H:i') : '—';
                            $actualOut = $record->last_out ? $record->last_out->format('H:i') : '—';
                            $statusValue = $record->status->value;
                            $nepaliStatus = $__statusNepali[$statusValue] ?? 'अनुपस्थित';
                            $badge = $__badgeClass[$statusValue] ?? 'badge-absent';
                            $late = $record->late_minutes > 0 ? $record->late_minutes.' मिनेट' : '—';
                            $early = $record->early_leave_minutes > 0 ? $record->early_leave_minutes.' मिनेट' : '—';
                            if (in_array($record->status, [
                                \App\Enums\AttendanceStatus::Holiday,
                                \App\Enums\AttendanceStatus::HolidayPresent,
                                \App\Enums\AttendanceStatus::HolidayPresentIncomplete,
                            ], true) && isset($holidayTitles[$record->employee_id])) {
                                $nepaliStatus .= ' — '.$holidayTitles[$record->employee_id];
                            }
                        @endphp
                        <tr>
                            <td class="text-center">{{ $u($index + 1) }}</td>
                            <td>{{ $u($emp->emp_pin ?? '—') }}</td>
                            <td>
                                {{ $u($emp->full_name_en ?? $emp->full_name ?? '—') }}
                                @if (! empty($emp->full_name_ne))
                                    <div class="name-np">{{ $u($emp->full_name_ne) }}</div>
                                @endif
                            </td>
                            <td>{{ $u($emp->designation?->title ?? '—') }}</td>
                            <td class="text-center">{{ $u($recordBsDate) }}</td>
                            <td class="text-center">{{ $u($expectedIn) }}</td>
                            <td class="text-center">{{ $u($actualIn) }}</td>
                            <td class="text-center">{{ $u($late) }}</td>
                            <td class="text-center">{{ $u($expectedOut) }}</td>
                            <td class="text-center">{{ $u($actualOut) }}</td>
                            <td class="text-center">{{ $u($early) }}</td>
                            <td class="text-center"><span class="{{ $badge }} np">{{ $u($nepaliStatus) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center">No attendance records found for {{ $u($selectedDateLabel ?? $bsDate) }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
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
        @endif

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

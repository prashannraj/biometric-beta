@php
    $showActions = (bool) ($showActions ?? false);
    $fallbackBsDate = $bsDate ?? (\App\Support\BikramSambat::toBsString($selectedDate) ?? $selectedDate);
@endphp

<style>
    .daily-report-scope,
    .daily-report-scope * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .daily-status-present {
        background-color: #d1fae5 !important;
        color: #065f46 !important;
        border-color: #6ee7b7 !important;
    }

    .daily-status-late {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border-color: #fcd34d !important;
    }

    .daily-status-absent {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        border-color: #fca5a5 !important;
    }

    .daily-status-weekend {
        background-color: #e0e7ff !important;
        color: #3730a3 !important;
        border-color: #a5b4fc !important;
    }

    .daily-status-holiday {
        background-color: #dbeafe !important;
        color: #1e40af !important;
        border-color: #93c5fd !important;
    }

    .daily-status-leave {
        background-color: #e0f2fe !important;
        color: #075985 !important;
        border-color: #7dd3fc !important;
    }

    @media print {
        .daily-table-wrap {
            overflow: visible !important;
        }

        .daily-report-table {
            width: 100% !important;
            border-collapse: collapse !important;
        }

        .daily-report-table th,
        .daily-report-table td {
            border: 1px solid #475569 !important;
            padding: 3px 5px !important;
            font-size: 9.5px !important;
            line-height: 1.2 !important;
        }

        .daily-report-table th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
    }
</style>

<div class="daily-report-scope">
    <div class="daily-table-wrap w-full overflow-x-auto">
        <table class="daily-report-table min-w-full divide-y divide-slate-200 text-xs sm:text-sm">
            <thead class="bg-slate-50 text-left text-[11px] font-semibold text-slate-700">
                <tr>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">क्र.सं.<br><span class="text-[10px] font-normal text-slate-500">#</span></th>
                    <th class="px-2.5 py-2.5 whitespace-nowrap">Employee ID / Code<br><span class="text-[10px] font-normal text-slate-500">PIN / संकेत नं.</span></th>
                    <th class="px-3 py-2.5 whitespace-nowrap">Employee Name<br><span class="text-[10px] font-normal text-slate-500">कर्मचारीको नाम</span></th>
                    <th class="px-3 py-2.5 whitespace-nowrap">Designation / Dept<br><span class="text-[10px] font-normal text-slate-500">पद / विभाग</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">BS Date<br><span class="text-[10px] font-normal text-slate-500">मिति (BS)</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">Expected In<br><span class="text-[10px] font-normal text-slate-500">आउने समय</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">First In<br><span class="text-[10px] font-normal text-slate-500">आएको समय</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">Late<br><span class="text-[10px] font-normal text-slate-500">ढिलो आएको</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">Expected Out<br><span class="text-[10px] font-normal text-slate-500">जाने समय</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">Last Out<br><span class="text-[10px] font-normal text-slate-500">गएको समय</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">Early Leave<br><span class="text-[10px] font-normal text-slate-500">छिटो गएको</span></th>
                    <th class="px-2.5 py-2.5 text-center whitespace-nowrap">Overtime<br><span class="text-[10px] font-normal text-slate-500">अतिरिक्त समय</span></th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Status<br><span class="text-[10px] font-normal text-slate-500">अवस्था</span></th>
                    @if ($showActions)
                        <th class="no-print px-3 py-2.5 text-right whitespace-nowrap">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($dailyAttendances as $index => $record)
                    @php
                        $emp = $record->employee;
                        $shift = $emp?->shift;
                        $recordBsDate = $record->attendance_date
                            ? (\App\Support\BikramSambat::toBsString($record->attendance_date) ?? $fallbackBsDate)
                            : $fallbackBsDate;
                        $expectedIn = $shift?->start_time ? substr($shift->start_time, 0, 5) : null;
                        $expectedOut = $shift?->end_time ? substr($shift->end_time, 0, 5) : null;
                        $actualIn = $record->first_in ? $record->first_in->format('H:i') : null;
                        $actualOut = $record->last_out ? $record->last_out->format('H:i') : null;

                        $statusValue = $record->status->value;
                        $badgeClass = match ($statusValue) {
                            'Present' => 'daily-status-present',
                            'Late' => 'daily-status-late',
                            'Leave' => 'daily-status-leave',
                            'Holiday', 'Holiday Present', 'Holiday Present (Incomplete)' => 'daily-status-holiday',
                            'Weekend' => 'daily-status-weekend',
                            default => 'daily-status-absent',
                        };

                        $nepaliStatus = match ($statusValue) {
                            'Present' => 'उपस्थित',
                            'Late' => 'ढिलो उपस्थित',
                            'Leave' => 'बिदा',
                            'Holiday', 'Holiday Present', 'Holiday Present (Incomplete)' => 'बिदा',
                            'Weekend' => 'सा.बि.',
                            default => 'अनुपस्थित',
                        };

                        $statusLabel = $statusValue;
                        if (in_array($record->status, [
                            \App\Enums\AttendanceStatus::Holiday,
                            \App\Enums\AttendanceStatus::HolidayPresent,
                            \App\Enums\AttendanceStatus::HolidayPresentIncomplete,
                        ], true) && isset($holidayTitles[$record->employee_id])) {
                            $statusLabel .= ' — '.$holidayTitles[$record->employee_id];
                        }
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-2.5 py-2 text-center font-mono text-slate-600 whitespace-nowrap">
                            {{ \App\Support\BikramSambat::toNepaliDigits($index + 1) }}
                        </td>
                        <td class="px-2.5 py-2 font-mono whitespace-nowrap">
                            <div class="font-semibold text-slate-900">{{ $emp?->emp_pin ?? '—' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $emp?->sanket_number ?? '—' }}</div>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <div class="font-medium text-slate-900">{{ $emp?->full_name_en ?? $emp?->full_name ?? '—' }}</div>
                            @if (! empty($emp?->full_name_ne))
                                <div class="text-[11px] text-slate-500">{{ $emp->full_name_ne }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-slate-700 whitespace-nowrap">
                            <div class="font-medium">{{ $emp?->designation?->title ?? '—' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $emp?->department?->name ?? '—' }}</div>
                        </td>
                        <td class="px-2.5 py-2 text-center font-mono text-slate-700 whitespace-nowrap">
                            <div>{{ $recordBsDate }}</div>
                            <div class="text-[10px] text-slate-500">{{ \App\Support\BikramSambat::toNepaliDigits($recordBsDate) }}</div>
                        </td>
                        <td class="px-2.5 py-2 text-center font-mono text-slate-600 whitespace-nowrap">
                            {{ $expectedIn ?? '—' }}
                        </td>
                        <td class="px-2.5 py-2 text-center font-mono font-semibold text-slate-900 whitespace-nowrap">
                            {{ $actualIn ?? '—' }}
                        </td>
                        <td class="px-2.5 py-2 text-center whitespace-nowrap {{ $record->late_minutes > 0 ? 'font-semibold text-amber-700' : 'text-slate-500' }}">
                            {{ $record->late_minutes > 0 ? $record->late_minutes.'m' : '—' }}
                        </td>
                        <td class="px-2.5 py-2 text-center font-mono text-slate-600 whitespace-nowrap">
                            {{ $expectedOut ?? '—' }}
                        </td>
                        <td class="px-2.5 py-2 text-center font-mono font-semibold text-slate-900 whitespace-nowrap">
                            {{ $actualOut ?? '—' }}
                        </td>
                        <td class="px-2.5 py-2 text-center whitespace-nowrap {{ $record->early_leave_minutes > 0 ? 'font-semibold text-rose-700' : 'text-slate-500' }}">
                            {{ $record->early_leave_minutes > 0 ? $record->early_leave_minutes.'m' : '—' }}
                        </td>
                        <td class="px-2.5 py-2 text-center whitespace-nowrap {{ $record->overtime_minutes > 0 ? 'font-semibold text-indigo-700' : 'text-slate-500' }}">
                            {{ $record->overtime_minutes > 0 ? $record->overtime_minutes.'m' : '—' }}
                        </td>
                        <td class="px-3 py-2 text-center whitespace-nowrap">
                            <span class="inline-flex flex-col items-center rounded-md border px-2.5 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                <span>{{ $statusLabel }}</span>
                                <span class="text-[10px] font-medium opacity-90">{{ $nepaliStatus }}</span>
                            </span>
                        </td>
                        @if ($showActions)
                            <td class="no-print px-3 py-2 text-right whitespace-nowrap">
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
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showActions ? 14 : 13 }}" class="px-6 py-8 text-center text-slate-500">
                            No daily attendance records found for {{ \App\Support\BikramSambat::toNepaliDigits($selectedDateLabel ?? $fallbackBsDate) }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

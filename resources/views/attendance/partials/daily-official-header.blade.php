@php
    $logoUrl = $office?->logoUrl() ?? $office?->thumbnailUrl();
    $displayBsDate = $bsDate ?? (\App\Support\BikramSambat::toBsString($selectedDate) ?? $selectedDate);
    $nepaliBsDate = \App\Support\BikramSambat::toNepaliDigits($displayBsDate);
    $nepaliDateLabel = \App\Support\BikramSambat::toNepaliDigits($selectedDateLabel ?? $displayBsDate);
    $deptScope = $selectedDepartmentName ?? 'All Departments (सबै शाखा / विभाग)';
    $statusScope = ($selectedStatus ?? '') !== '' ? $selectedStatus : 'All Employees (सबै कर्मचारी)';
@endphp

<div class="daily-official-header border-b-2 border-slate-900 pb-4 mb-4">
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 text-center sm:text-left">
            @if ($logoUrl)
                <img
                    src="{{ $logoUrl }}"
                    alt="{{ $office->office_name ?? config('app.name') }} Logo"
                    class="h-14 w-14 rounded-lg object-contain border border-slate-200 bg-white p-1 shrink-0"
                >
            @else
                <div class="h-14 w-14 rounded-lg bg-slate-900 text-white flex items-center justify-center font-bold text-lg shrink-0">
                    {{ strtoupper(substr($office->office_name ?? 'BT', 0, 2)) }}
                </div>
            @endif
            <div>
                <div class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-wide">
                    {{ $office->office_name ?? config('app.name') }}
                </div>
                <div class="text-xs sm:text-sm text-slate-600">
                    {{ $office->address ?? 'Janakpur, Nepal' }}
                </div>
                @if (! empty($office->phone) || ! empty($office->email))
                    <div class="text-xs text-slate-500 mt-0.5">
                        @if (! empty($office->phone))
                            <span>Tel: {{ $office->phone }}</span>
                        @endif
                        @if (! empty($office->phone) && ! empty($office->email))
                            <span class="mx-1.5">&middot;</span>
                        @endif
                        @if (! empty($office->email))
                            <span>Email: {{ $office->email }}</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="text-center sm:text-right">
            <div class="inline-block rounded-md border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-700">
                <div class="font-bold text-slate-900 text-sm">दैनिक हाजिरी प्रतिवेदन</div>
                <div class="font-semibold text-slate-700">Daily Attendance Report</div>
            </div>
        </div>
    </div>

    <div class="mt-3 pt-2.5 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-slate-700">
        <div>
            <span class="text-slate-500 font-medium">BS Date (मिति):</span>
            <strong class="text-slate-900">{{ $displayBsDate }} BS</strong>
            <span class="text-slate-600">({{ $nepaliBsDate }} &middot; {{ $nepaliDateLabel }})</span>
        </div>
        <div class="sm:text-center">
            <span class="text-slate-500 font-medium">Department / Branch:</span>
            <strong class="text-slate-900">{{ $deptScope }}</strong>
        </div>
        <div class="sm:text-right">
            <span class="text-slate-500 font-medium">Scope:</span>
            <strong class="text-slate-900">{{ $statusScope }}</strong>
            @if (! empty($search))
                <span class="text-slate-600">&middot; Search: "{{ $search }}"</span>
            @endif
            <span class="text-slate-600">&middot; Records: <strong>{{ count($dailyAttendances) }}</strong></span>
        </div>
    </div>
</div>

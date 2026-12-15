@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Executive Dashboard</h1>
            <p class="text-sm text-slate-500">Real-time workforce attendance, ZKTeco ADMS device status, and quick actions.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('dashboard.recalculate') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition">
                    Recalculate Past Logs
                </button>
            </form>
            <a href="{{ route('attendance.export') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-slate-700 transition">
                Export Today CSV
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Employees</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $kpis['total_active_employees'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Present Today</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $kpis['present_today'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Late Today</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $kpis['late_today'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">On Leave Today</p>
            <p class="mt-2 text-2xl font-bold text-sky-600">{{ $kpis['on_leave_today'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Absent Today</p>
            <p class="mt-2 text-2xl font-bold text-rose-600">{{ $kpis['absent_today'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Online / Devices</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600">
                {{ $kpis['online_devices'] }} <span class="text-base font-medium text-slate-400">/ {{ $kpis['total_devices'] }}</span>
            </p>
        </div>
    </div>

    {{-- Devices Live Status --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">ZKTeco Devices Status</h2>
                <p class="text-xs text-slate-500">Online within 120 seconds of last ADMS heartbeat. Pending commands: {{ $kpis['pending_commands'] }}</p>
            </div>
            <a href="{{ route('devices.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">View all logs &rarr;</a>
        </div>
        <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm whitespace-nowrap">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Serial Number</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Device / Area</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">IP Address</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Last Heartbeat</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Status</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($devices as $device)
                        <tr>
                            <td class="px-3 py-2.5 text-xs sm:text-sm font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $device->serial_number }}</td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-700 whitespace-nowrap">{{ $device->device_name ?? 'Biometric Terminal' }} <span class="text-xs text-slate-400">({{ $device->area_name }})</span></td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm font-mono text-slate-600 whitespace-nowrap">{{ $device->ip_address ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $device->last_heartbeat_at ? $device->last_heartbeat_at->diffForHumans() : 'Never' }}</td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $device->is_online ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $device->is_online ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $device->is_online ? 'Online' : 'Offline' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="{{ route('devices.command', $device) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="sync_time">
                                        <button type="submit" class="rounded-lg bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">Sync Time</button>
                                    </form>
                                    <form method="POST" action="{{ route('devices.command', $device) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="reboot">
                                        <button type="submit" class="rounded-lg bg-rose-50 hover:bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">Reboot</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-2.5 text-xs sm:text-sm text-center text-slate-500 whitespace-nowrap">No devices connected yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {{-- Today's Attendance Live Table with Quick Search --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" x-data="{ q: '' }">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Today's Attendance ({{ today()->toDateString() }})</h2>
                </div>
                <input
                    type="search"
                    x-model="q"
                    placeholder="Quick filter..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-indigo-500 focus:outline-none"
                >
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">PIN</th>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">In / Out</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($dailyAttendances as $record)
                            @php
                                $searchKey = strtolower(($record->employee?->emp_pin ?? '').' '.($record->employee?->full_name ?? '').' '.($record->employee?->sanket_number ?? ''));
                                $badgeClass = match ($record->status->value) {
                                    'Present' => 'bg-emerald-50 text-emerald-700',
                                    'Late' => 'bg-amber-50 text-amber-700',
                                    'Leave' => 'bg-sky-50 text-sky-700',
                                    'Holiday', 'Holiday Present', 'Holiday Present (Incomplete)' => 'bg-purple-50 text-purple-700',
                                    'Weekend' => 'bg-indigo-50 text-indigo-700',
                                    default => 'bg-rose-50 text-rose-700',
                                };
                            @endphp
                            <tr x-show="q === '' || @js($searchKey).includes(q.toLowerCase())">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900">{{ $record->employee?->emp_pin ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-800">
                                    <div>{{ $record->employee?->full_name ?? '—' }}</div>
                                    <div class="text-xs text-slate-400">{{ $record->employee?->department?->name ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                    {{ $record->first_in?->format('H:i') ?? '—' }} / {{ $record->last_out?->format('H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                        {{ $record->status->value }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-center text-slate-500">No attendance calculated for today yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Live Raw ADMS Punches --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" x-data="{ logQ: '' }">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Recent Raw ADMS Punches</h2>
                <input
                    type="search"
                    x-model="logQ"
                    placeholder="Filter PIN / Name..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-indigo-500 focus:outline-none"
                >
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Time</th>
                            <th class="px-4 py-3">Device</th>
                            <th class="px-4 py-3">PIN</th>
                            <th class="px-4 py-3">Employee</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($attendanceLogs as $log)
                            @php
                                $logKey = strtolower($log->emp_pin.' '.$log->device_sn.' '.($log->employee?->full_name ?? 'unassigned'));
                            @endphp
                            <tr x-show="logQ === '' || @js($logKey).includes(logQ.toLowerCase())">
                                <td class="px-4 py-3 font-mono text-xs text-slate-800">{{ $log->punch_time?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $log->device_sn }}</td>
                                <td class="px-4 py-3 font-mono font-medium text-slate-900">{{ $log->emp_pin }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $log->employee?->full_name ?? 'Unassigned' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-center text-slate-500">No raw punch logs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

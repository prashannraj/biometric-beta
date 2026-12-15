@extends('layouts.app')

@section('title', 'Monthly Report')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Monthly Attendance Report</h1>
            <p class="text-sm text-slate-500">Aggregated attendance summary for {{ $month }}.</p>
        </div>
        <a
            href="{{ route('reports.monthly.export', ['month' => $month, 'department_id' => $selectedDepartmentId, 'search' => $search]) }}"
            class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
        >
            Download Monthly CSV
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <form method="GET" action="{{ route('reports.monthly') }}" class="flex flex-wrap items-center gap-3">
                <input type="month" name="month" value="{{ $month }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <select name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search Name, PIN, or Sanket No..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-[220px]"
                >
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Generate</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Sanket No.</th>
                        <th class="px-4 py-3">Device PIN</th>
                        <th class="px-4 py-3">Full Name</th>
                        <th class="px-4 py-3">Post / Designation</th>
                        <th class="px-4 py-3">Department</th>
                        <th class="px-4 py-3 text-center">Present</th>
                        <th class="px-4 py-3 text-center">Late</th>
                        <th class="px-4 py-3 text-center">Absent</th>
                        <th class="px-4 py-3 text-center">Leave</th>
                        <th class="px-4 py-3 text-center">Working Days</th>
                        <th class="px-4 py-3 text-center">Weekend</th>
                        <th class="px-4 py-3 text-center">Holiday</th>
                        <th class="px-4 py-3 text-center">Holiday Present</th>
                        <th class="px-4 py-3 text-right">Late Mins</th>
                        <th class="px-4 py-3 text-right">OT Mins</th>
                        <th class="px-4 py-3 text-right">Worked Hours</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($rows as $row)
                        @php($emp = $row['employee'])
                        <tr>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $emp->sanket_number ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono font-medium text-slate-900">{{ $emp->emp_pin }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $emp->full_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $emp->designation?->title ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $emp->department?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-emerald-700">{{ $row['present_days'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-amber-600">{{ $row['late_days'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-rose-600">{{ $row['absent_days'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-sky-600">{{ $row['leave_days'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $row['working_days'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-indigo-700">{{ $row['weekend_days'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-purple-700">{{ $row['holiday_days'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-purple-700">{{ $row['holiday_present_days'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ $row['total_late_minutes'] }}</td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ $row['total_overtime_minutes'] }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">{{ $row['total_worked_hours'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="16" class="px-6 py-8 text-center text-slate-500">No employees found for the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

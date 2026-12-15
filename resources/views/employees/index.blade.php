@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    <div x-data="{ editingId: null }" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Employees Management</h1>
                <p class="text-sm text-slate-500">Manage Sanket codes, device PINs, posts, shifts, active status, and ADMS sync.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            {{-- Add Employee Form --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm self-start">
                <h2 class="text-base font-semibold text-slate-900 mb-1">Add Employee</h2>
                <p class="text-xs text-slate-500 mb-4">Auto-recalculates past logs matching PIN &amp; queues sync to all devices.</p>

                <form method="POST" action="{{ route('employees.store') }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="emp_pin" class="block text-xs font-medium text-slate-700 mb-1">Device PIN *</label>
                            <input id="emp_pin" name="emp_pin" type="text" value="{{ old('emp_pin') }}" required
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="1003">
                        </div>
                        <div>
                            <label for="sanket_number" class="block text-xs font-medium text-slate-700 mb-1">Sanket No. (संकेत नं.)</label>
                            <input id="sanket_number" name="sanket_number" type="text" value="{{ old('sanket_number') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="SNK-1003">
                        </div>
                    </div>

                    <div>
                        <label for="gender" class="block text-xs font-medium text-slate-700 mb-1">Gender (for female-only holidays)</label>
                        <select id="gender" name="gender" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Not specified</option>
                            <option value="female" @selected(old('gender') === 'female')>Female</option>
                            <option value="male" @selected(old('gender') === 'male')>Male</option>
                            <option value="other" @selected(old('gender') === 'other')>Other</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="full_name_en" class="block text-xs font-medium text-slate-700 mb-1">Full Name (English) *</label>
                            <input id="full_name_en" name="full_name_en" type="text" value="{{ old('full_name_en') }}" required
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Ram Bahadur Thapa">
                        </div>
                        <div>
                            <label for="full_name_ne" class="block text-xs font-medium text-slate-700 mb-1">Full Name (नेपालीमा)</label>
                            <input id="full_name_ne" name="full_name_ne" type="text" value="{{ old('full_name_ne') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="राम बहादुर थापा">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="department_id" class="block text-xs font-medium text-slate-700 mb-1">Department</label>
                            <select id="department_id" name="department_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— None —</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="designation_id" class="block text-xs font-medium text-slate-700 mb-1">Post / Designation</label>
                            <select id="designation_id" name="designation_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— None —</option>
                                @foreach ($designations as $designation)
                                    <option value="{{ $designation->id }}" @selected(old('designation_id') == $designation->id)>{{ $designation->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="shift_id" class="block text-xs font-medium text-slate-700 mb-1">Shift</label>
                            <select id="shift_id" name="shift_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— None —</option>
                                @foreach ($shifts as $shift)
                                    <option value="{{ $shift->id }}" @selected(old('shift_id') == $shift->id)>
                                        {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="card_number" class="block text-xs font-medium text-slate-700 mb-1">Card Number</label>
                            <input id="card_number" name="card_number" type="text" value="{{ old('card_number') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="0001003">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label for="privilege" class="block text-xs font-medium text-slate-700 mb-1">Device Privilege</label>
                            <select id="privilege" name="privilege" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="0" @selected(old('privilege', '0') == '0')>0 - Normal User</option>
                                <option value="2" @selected(old('privilege') == '2')>2 - Enroller</option>
                                <option value="6" @selected(old('privilege') == '6')>6 - Admin</option>
                                <option value="14" @selected(old('privilege') == '14')>14 - Super Admin</option>
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 pt-4 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-indigo-600">
                            <span>Active Employee</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                        Save Employee &amp; Sync
                    </button>
                </form>
            </div>

            {{-- Employees Directory --}}
            <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">Employee Directory ({{ $employees->count() }})</h2>
            <form method="GET" action="{{ route('employees.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, PIN, or Sanket No..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md"
                >
                <select name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    <option value="">All Departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                        <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            <option value="">All Status</option>
                            <option value="active" @selected($selectedStatus === 'active')>Active</option>
                            <option value="inactive" @selected($selectedStatus === 'inactive')>Inactive</option>
                        </select>
                        <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3 py-1.5 text-sm font-medium text-white">Filter</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">PIN / Sanket</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Full Name</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Dept &amp; Post</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Shift</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Status</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($employees as $employee)
                                <tr>
                                    <td class="px-4 py-3 font-mono">
                                        <div class="font-semibold text-slate-900">{{ $employee->emp_pin }}</div>
                                        <div class="text-xs text-slate-400">{{ $employee->sanket_number ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-900">{{ $employee->full_name_en ?? $employee->full_name }}</div>
                                        <div class="text-xs font-medium text-slate-600">{{ $employee->full_name_ne ?? '—' }}</div>
                                        <div class="text-xs text-slate-400">{{ $employee->email ?? $employee->phone ?? '—' }} · {{ ucfirst($employee->gender ?? 'gender not specified') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        <div>{{ $employee->department?->name ?? '—' }}</div>
                                        <div class="text-xs text-slate-400">{{ $employee->designation?->title ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        {{ $employee->shift ? $employee->shift->name : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('employees.toggle-status', $employee) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold transition {{ $employee->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                                                {{ $employee->is_active ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            @click="editingId = editingId === {{ $employee->id }} ? null : {{ $employee->id }}"
                                            class="rounded-lg bg-slate-100 hover:bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700"
                                        >
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                                <tr x-cloak x-show="editingId === {{ $employee->id }}" class="bg-slate-50">
                                    <td colspan="6" class="px-4 py-4">
                                        <form method="POST" action="{{ route('employees.update', $employee) }}" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-3 items-end">
                                            @csrf
                                            @method('PUT')
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">PIN *</label>
                                                <input name="emp_pin" type="text" value="{{ $employee->emp_pin }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Sanket No.</label>
                                                <input name="sanket_number" type="text" value="{{ $employee->sanket_number }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Full Name (English) *</label>
                                                <input name="full_name_en" type="text" value="{{ $employee->full_name_en }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Full Name (नेपालीमा)</label>
                                                <input name="full_name_ne" type="text" value="{{ $employee->full_name_ne }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Gender</label>
                                                <select name="gender" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    <option value="">Not specified</option>
                                                    <option value="female" @selected($employee->gender === 'female')>Female</option>
                                                    <option value="male" @selected($employee->gender === 'male')>Male</option>
                                                    <option value="other" @selected($employee->gender === 'other')>Other</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Department</label>
                                                <select name="department_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    <option value="">— None —</option>
                                                    @foreach ($departments as $department)
                                                        <option value="{{ $department->id }}" @selected($employee->department_id === $department->id)>{{ $department->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Designation</label>
                                                <select name="designation_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    <option value="">— None —</option>
                                                    @foreach ($designations as $designation)
                                                        <option value="{{ $designation->id }}" @selected($employee->designation_id === $designation->id)>{{ $designation->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Shift</label>
                                                <select name="shift_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    <option value="">— None —</option>
                                                    @foreach ($shifts as $shift)
                                                        <option value="{{ $shift->id }}" @selected($employee->shift_id === $shift->id)>{{ $shift->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Card No.</label>
                                                <input name="card_number" type="text" value="{{ $employee->card_number }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                                                <select name="is_active" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                    <option value="1" @selected($employee->is_active)>Active</option>
                                                    <option value="0" @selected(!$employee->is_active)>Inactive</option>
                                                </select>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white">Update</button>
                                                <button type="button" @click="editingId = null" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700">Cancel</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">No employees match your filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

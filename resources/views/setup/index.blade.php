@extends('layouts.app')

@section('title', 'Master Setup')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Master Setup &amp; HR Configuration</h1>
        <p class="text-sm text-slate-500">Configure office, departments, employee posts, shifts, leave categories, and public holidays.</p>
        <a href="{{ route('setup.public-holidays') }}" class="mt-3 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Manage Public Holidays
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        {{-- Office Profile Settings --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-base font-semibold text-slate-900">Office Settings</h2>
                <p class="text-xs text-slate-500 mt-0.5">Manage branding, organization details, and weekend/overtime rules shown across the application.</p>
            </div>

            <form method="POST" action="{{ route('setup.office.update') }}" class="p-6 space-y-5" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- Section 1: Branding & Logo/Thumbnail --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-4">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700">Branding &amp; Logo / Thumbnail</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Displayed in the top navigation bar, browser favicon, and printable reports.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-lg border border-slate-200 bg-white p-3.5 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700">Office Logo</span>
                                <span class="text-[11px] text-slate-400">Max 2MB</span>
                            </div>
                            @if ($office->logoUrl())
                                <div class="h-20 flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 p-2">
                                    <img src="{{ $office->logoUrl() }}" alt="Office Logo" class="max-h-16 w-auto rounded object-contain">
                                </div>
                            @else
                                <div class="h-20 flex items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50">
                                    <span class="text-xs text-slate-400">No logo uploaded</span>
                                </div>
                            @endif
                            <div>
                                <label for="office_logo" class="sr-only">Upload Office Logo</label>
                                <input id="office_logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                       class="block w-full text-xs text-slate-600 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                <p class="mt-1 text-[11px] text-slate-500">PNG, JPG, WebP, or SVG</p>
                                @error('logo')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-white p-3.5 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700">Office Thumbnail</span>
                                <span class="text-[11px] text-slate-400">Max 1MB</span>
                            </div>
                            @if ($office->thumbnailUrl())
                                <div class="h-20 flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 p-2">
                                    <img src="{{ $office->thumbnailUrl() }}" alt="Office Thumbnail" class="max-h-16 w-auto rounded object-contain">
                                </div>
                            @else
                                <div class="h-20 flex items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50">
                                    <span class="text-xs text-slate-400">No thumbnail uploaded</span>
                                </div>
                            @endif
                            <div>
                                <label for="office_thumbnail" class="sr-only">Upload Office Thumbnail</label>
                                <input id="office_thumbnail" name="thumbnail" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                       class="block w-full text-xs text-slate-600 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                <p class="mt-1 text-[11px] text-slate-500">PNG, JPG, WebP, or SVG</p>
                                @error('thumbnail')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Organization Details --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3.5">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700">Organization Details</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Official office name, address, and contact information.</p>
                    </div>

                    <div>
                        <label for="office_name" class="block text-xs font-medium text-slate-700 mb-1">Office Name <span class="text-rose-500">*</span></label>
                        <input id="office_name" name="office_name" type="text" value="{{ old('office_name', $office->office_name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    </div>

                    <div>
                        <label for="address" class="block text-xs font-medium text-slate-700 mb-1">Address <span class="text-rose-500">*</span></label>
                        <input id="address" name="address" type="text" value="{{ old('address', $office->address) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="office_phone" class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                            <input id="office_phone" name="phone" type="text" value="{{ old('phone', $office->phone) }}" placeholder="+977-..."
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        </div>
                        <div>
                            <label for="office_email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                            <input id="office_email" name="email" type="email" value="{{ old('email', $office->email) }}" placeholder="office@example.org"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        </div>
                    </div>
                </div>

                {{-- Section 3: Weekend & Overtime Rules --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700">Weekend &amp; Overtime Rules</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Configure weekly off days and how holiday or weekend attendance is calculated.</p>
                    </div>

                    <div class="space-y-2.5">
                        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-white p-3 cursor-pointer hover:border-indigo-300 transition">
                            <input type="hidden" name="saturday_off" value="0">
                            <input type="checkbox" name="saturday_off" value="1" @checked(old('saturday_off', $office->saturday_off ?? true))
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div class="min-w-0">
                                <span class="block text-sm font-medium text-slate-800">Saturday is a weekend</span>
                                <span class="block text-xs text-slate-500">Marks every Saturday as a weekly off day (सा.बि.).</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-white p-3 cursor-pointer hover:border-indigo-300 transition">
                            <input type="hidden" name="sunday_off" value="0">
                            <input type="checkbox" name="sunday_off" value="1" @checked(old('sunday_off', $office->sunday_off ?? false))
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div class="min-w-0">
                                <span class="block text-sm font-medium text-slate-800">Sunday is a weekend (for NGOs / 2-day weekend)</span>
                                <span class="block text-xs text-slate-500">Enable for organizations observing Sunday off or a two-day weekend.</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-white p-3 cursor-pointer hover:border-indigo-300 transition">
                            <input type="hidden" name="holiday_work_as_overtime" value="0">
                            <input type="checkbox" name="holiday_work_as_overtime" value="1" @checked(old('holiday_work_as_overtime', $office->holiday_work_as_overtime ?? true))
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div class="min-w-0">
                                <span class="block text-sm font-medium text-slate-800">Count holiday/weekend work as overtime</span>
                                <span class="block text-xs text-slate-500">Credits punches recorded on public holidays or weekly off days as overtime minutes.</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Action Bar --}}
                <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <p class="text-xs text-slate-500">Updating weekend or overtime rules automatically recalculates attendance.</p>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 hover:bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        Save Office Profile
                    </button>
                </div>
            </form>
        </div>

        {{-- Departments CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" x-data="{ editDept: null }">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-base font-semibold text-slate-900">Departments</h2>
                <p class="text-xs text-slate-500 mt-0.5">Create and manage organizational departments and codes.</p>
            </div>

            <div class="p-6">

            <form method="POST" action="{{ route('setup.departments.store') }}" class="flex flex-wrap gap-2 mb-4">
                @csrf
                <input name="name" type="text" required placeholder="Department Name" class="flex-1 min-w-[140px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <input name="code" type="text" required placeholder="Code (e.g. FIN)" class="w-32 rounded-lg border border-slate-300 px-3 py-1.5 text-sm uppercase">
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add</button>
            </form>

            <div class="divide-y divide-slate-200">
                @foreach ($departments as $department)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded">{{ $department->code }}</span>
                                <span class="ml-2 text-sm font-medium text-slate-800">{{ $department->name }}</span>
                                <span class="ml-1 text-xs text-slate-400">({{ $department->employees_count }})</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editDept = editDept === {{ $department->id }} ? null : {{ $department->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.departments.destroy', $department) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editDept === {{ $department->id }}" method="POST" action="{{ route('setup.departments.update', $department) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            @method('PUT')
                            <input name="name" type="text" value="{{ $department->name }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <input name="code" type="text" value="{{ $department->code }}" required class="w-24 rounded-lg border border-slate-300 px-2.5 py-1 text-xs uppercase">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
            </div>
        </div>

        {{-- Designations / Employee Posts CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editPost: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Employee Posts / Designations</h2>

            <form method="POST" action="{{ route('setup.designations.store') }}" class="flex flex-wrap gap-2 mb-4">
                @csrf
                <input name="title" type="text" required placeholder="Post Title (e.g. IT Officer)" class="flex-1 min-w-[150px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <input name="level" type="text" placeholder="Level (optional)" class="w-32 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add</button>
            </form>

            <div class="divide-y divide-slate-200">
                @foreach ($designations as $designation)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-medium text-slate-800">{{ $designation->title }}</span>
                                @if ($designation->level)
                                    <span class="ml-1.5 text-xs text-slate-500">({{ $designation->level }})</span>
                                @endif
                                <span class="ml-1 text-xs text-slate-400">· {{ $designation->employees_count }} emp</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editPost = editPost === {{ $designation->id }} ? null : {{ $designation->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.designations.destroy', $designation) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editPost === {{ $designation->id }}" method="POST" action="{{ route('setup.designations.update', $designation) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            @method('PUT')
                            <input name="title" type="text" value="{{ $designation->title }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <input name="level" type="text" value="{{ $designation->level }}" class="w-28 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Leave Categories CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editCat: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Leave Categories</h2>

            <form method="POST" action="{{ route('setup.leave-categories.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 mb-4 items-center">
                @csrf
                <input name="name" type="text" required placeholder="Category Name" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <input name="code" type="text" required placeholder="Code" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm uppercase">
                <input name="days_per_year" type="number" min="0" value="12" required class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 sm:col-span-2">
                    <input type="hidden" name="is_paid" value="0">
                    <input type="checkbox" name="is_paid" value="1" checked class="rounded border-slate-300 text-indigo-600">
                    <span>Paid Leave</span>
                </label>
                <button type="submit" class="sm:col-span-2 rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add Category</button>
            </form>

            <div class="divide-y divide-slate-200">
                @foreach ($leaveCategories as $category)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-sky-700 bg-sky-50 px-2 py-0.5 rounded">{{ $category->code }}</span>
                                <span class="ml-2 text-sm font-medium text-slate-800">{{ $category->name }}</span>
                                <span class="ml-1 text-xs text-slate-500">({{ $category->days_per_year }}d/yr · {{ $category->is_paid ? 'Paid' : 'Unpaid' }})</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editCat = editCat === {{ $category->id }} ? null : {{ $category->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.leave-categories.destroy', $category) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editCat === {{ $category->id }}" method="POST" action="{{ route('setup.leave-categories.update', $category) }}" class="mt-2 flex flex-wrap gap-2 items-center">
                            @csrf
                            @method('PUT')
                            <input name="name" type="text" value="{{ $category->name }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <input name="code" type="text" value="{{ $category->code }}" required class="w-20 rounded-lg border border-slate-300 px-2.5 py-1 text-xs uppercase">
                            <input name="days_per_year" type="number" min="0" value="{{ $category->days_per_year }}" required class="w-16 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <label class="inline-flex items-center gap-1 text-xs">
                                <input type="hidden" name="is_paid" value="0">
                                <input type="checkbox" name="is_paid" value="1" @checked($category->is_paid)>
                                <span>Paid</span>
                            </label>
                            <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Work Shifts CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editShift: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Work Shifts</h2>
            <p class="text-xs text-slate-500 mb-4">Shift timings are used to calculate late, early-leave, and overtime minutes.</p>

            @error('shift')
                <div class="mb-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('setup.shifts.store') }}" class="grid grid-cols-2 sm:grid-cols-3 gap-2 mb-4 items-center">
                @csrf
                <input name="name" type="text" required placeholder="Shift Name (e.g. Day Shift)" class="col-span-2 sm:col-span-3 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <div>
                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Start Time</label>
                    <input name="start_time" type="time" value="09:30" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">End Time</label>
                    <input name="end_time" type="time" value="17:30" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Overtime After (min)</label>
                    <input name="overtime_after_minutes" type="number" min="0" value="30" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Late Grace (min)</label>
                    <input name="grace_in_minutes" type="number" min="0" value="15" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Early-out Grace (min)</label>
                    <input name="grace_out_minutes" type="number" min="0" value="10" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <button type="submit" class="self-end rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add Shift</button>
            </form>

            <div class="divide-y divide-slate-200">
                @forelse ($shifts as $shift)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-medium text-slate-800">{{ $shift->name }}</span>
                                <span class="ml-1.5 font-mono text-xs text-slate-500">{{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }}</span>
                                <span class="ml-1 text-xs text-slate-400">· grace {{ $shift->grace_in_minutes }}m · OT after {{ $shift->overtime_after_minutes }}m · {{ $shift->employees_count }} emp</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editShift = editShift === {{ $shift->id }} ? null : {{ $shift->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.shifts.destroy', $shift) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editShift === {{ $shift->id }}" method="POST" action="{{ route('setup.shifts.update', $shift) }}" class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-2 items-center">
                            @csrf
                            @method('PUT')
                            <input name="name" type="text" value="{{ $shift->name }}" required class="col-span-2 sm:col-span-3 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Start Time</label>
                                <input name="start_time" type="time" value="{{ substr($shift->start_time, 0, 5) }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-0.5">End Time</label>
                                <input name="end_time" type="time" value="{{ substr($shift->end_time, 0, 5) }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Overtime After (min)</label>
                                <input name="overtime_after_minutes" type="number" min="0" value="{{ $shift->overtime_after_minutes }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Late Grace (min)</label>
                                <input name="grace_in_minutes" type="number" min="0" value="{{ $shift->grace_in_minutes }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Early-out Grace (min)</label>
                                <input name="grace_out_minutes" type="number" min="0" value="{{ $shift->grace_out_minutes }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            </div>
                            <button type="submit" class="self-end rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @empty
                    <p class="py-3 text-sm text-slate-500">No shifts yet. Add your first shift above.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

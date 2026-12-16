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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Office Profile Settings --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Office Settings</h2>
            <p class="text-xs text-slate-500 mb-4">Dynamically shown in the top header across the entire application.</p>

            <form method="POST" action="{{ route('setup.office.update') }}" class="space-y-3.5" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- Logo & Thumbnail Previews --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-3">
                    <div class="border border-slate-200 rounded-lg p-3 bg-slate-50">
                        <label class="block text-[10px] uppercase font-semibold text-slate-500 mb-2">Office Logo</label>
                        @if ($office->logoUrl())
                            <img src="{{ $office->logoUrl() }}" alt="Office Logo" class="h-16 mx-auto mb-1 rounded border border-slate-200">
                            <p class="text-[10px] text-slate-500 text-center">Current logo</p>
                        @else
                            <div class="h-16 flex items-center justify-center rounded border border-dashed border-slate-300 bg-white">
                                <span class="text-xs text-slate-400">No logo</span>
                            </div>
                            <p class="text-[10px] text-slate-500 text-center">Upload a logo</p>
                        @endif
                    </div>
                    <div class="border border-slate-200 rounded-lg p-3 bg-slate-50">
                        <label class="block text-[10px] uppercase font-semibold text-slate-500 mb-2">Office Thumbnail</label>
                        @if ($office->thumbnailUrl())
                            <img src="{{ $office->thumbnailUrl() }}" alt="Office Thumbnail" class="h-16 mx-auto mb-1 rounded border border-slate-200">
                            <p class="text-[10px] text-slate-500 text-center">Current thumbnail</p>
                        @else
                            <div class="h-16 flex items-center justify-center rounded border border-dashed border-slate-300 bg-white">
                                <span class="text-xs text-slate-400">No thumbnail</span>
                            </div>
                            <p class="text-[10px] text-slate-500 text-center">Upload thumbnail</p>
                        @endif
                    </div>
                </div>

                {{-- Logo Upload --}}
                <div>
                    <label for="office_logo" class="block text-xs font-medium text-slate-700 mb-1">Office Logo (PNG/JPG/WebP, max 2MB)</label>
                    <input id="office_logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                {{-- Thumbnail Upload --}}
                <div>
                    <label for="office_thumbnail" class="block text-xs font-medium text-slate-700 mb-1">Office Thumbnail (PNG/JPG/WebP, max 1MB)</label>
                    <input id="office_thumbnail" name="thumbnail" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="office_name" class="block text-xs font-medium text-slate-700 mb-1">Office Name *</label>
                    <input id="office_name" name="office_name" type="text" value="{{ old('office_name', $office->office_name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="address" class="block text-xs font-medium text-slate-700 mb-1">Address *</label>
                    <input id="address" name="address" type="text" value="{{ old('address', $office->address) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="office_phone" class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                        <input id="office_phone" name="phone" type="text" value="{{ old('phone', $office->phone) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="office_email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                        <input id="office_email" name="email" type="email" value="{{ old('email', $office->email) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-slate-100 pt-3">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="hidden" name="saturday_off" value="0">
                        <input type="checkbox" name="saturday_off" value="1" @checked(old('saturday_off', $office->saturday_off ?? true)) class="rounded border-slate-300 text-indigo-600">
                        <span>Saturday is a weekend</span>
                    </label>

                    <label class=\"inline-flex items-center gap-2 text-sm text-slate-700\">
                        <input type=\"hidden\" name=\"sunday_off\" value=\"0\">
                        <input type=\"checkbox\" name=\"sunday_off\" value=\"1\" @checked(old('sunday_off', $office->sunday_off ?? false)) class=\"rounded border-slate-300 text-indigo-600\">
                        <span>Sunday is a weekend (for NGOs / 2-day weekend)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="hidden" name="holiday_work_as_overtime" value="0">
                        <input type="checkbox" name="holiday_work_as_overtime" value="1" @checked(old('holiday_work_as_overtime', $office->holiday_work_as_overtime ?? true)) class="rounded border-slate-300 text-indigo-600">
                        <span>Count holiday/weekend work as overtime</span>
                    </label>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white">
                    Save Office Profile
                </button>
            </form>
        </div>

        {{-- Departments CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editDept: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Departments</h2>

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

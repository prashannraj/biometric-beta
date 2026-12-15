@extends('layouts.app')

@section('title', 'Public Holidays Management')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Public Holidays Management</h1>
    <p class="text-sm text-slate-500">Manage public holidays with Bikram Sambat date support.</p>
    <a href="{{ route('setup.index') }}" class="mt-2 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-800">Back to Master Setup</a>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-6">
    <h2 class="text-base font-semibold text-slate-900 mb-4">Add Public Holiday</h2>
    <form method="POST" action="{{ route('setup.public-holidays.store') }}" class="space-y-2.5">
        @csrf
        <input type="hidden" name="list_bs_year" value="{{ $selectedBsYear }}">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mb-3">
            <div><input required name="title" type="text" value="{{ old('title') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Holiday title"></div>
            <div>
                <select required name="bs_year" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ([2083, 2084] as $year)
                        <option value="{{ $year }}" @selected((int) old('bs_year', $bsYear) === $year)>{{ \App\Support\BikramSambat::toNepaliDigits((string) $year) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mb-3">
            <div>
                <input required name="bs_date" type="text" value="{{ old('bs_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="बैशाख १, २०८३ or २०८३-०१-०१">
                @error('bs_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div><select required name="holiday_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="public">Public Holiday</option><option value="province">Province Holiday</option><option value="female_only">Female Only</option><option value="optional">Optional</option></select></div>
        </div>
        <div><textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm resize-none" placeholder="Description (optional)">{{ old('description') }}</textarea></div>
        <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white">Add Public Holiday</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Import Holidays</h2>
            <p class="text-xs text-slate-500">Upload CSV or JSON with title, bs_year, bs_date, and holiday_type. Optional fields: description and is_active.</p>
        </div>
        <a href="{{ route('setup.public-holidays.template') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Download CSV Sample</a>
    </div>
    <form method="POST" action="{{ route('setup.public-holidays.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
        @csrf
        <input type="hidden" name="list_bs_year" value="{{ $selectedBsYear }}">
        <div class="min-w-[220px] flex-1">
            <label for="holiday_file" class="block text-xs font-medium text-slate-700 mb-1">CSV or JSON file (max 2 MB)</label>
            <input id="holiday_file" name="holiday_file" type="file" accept=".csv,.json,text/csv,application/json" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach ($errors->get('holiday_file') as $message)
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @endforeach
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white">Import</button>
    </form>
</div>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Holiday List ({{ $holidays->count() }})</h2>
                <p class="text-xs text-slate-500">Active dates are applied to attendance and working-day reports.</p>
            </div>
            <form method="GET" action="{{ route('setup.public-holidays') }}" class="flex items-center gap-2">
                <label for="holiday_bs_year" class="text-sm font-medium text-slate-700">BS Year</label>
                <select id="holiday_bs_year" name="bs_year" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="all" @selected($selectedBsYear === 'all')>All</option>
                    <option value="2083" @selected($selectedBsYear === '2083')>२०८३</option>
                    <option value="2084" @selected($selectedBsYear === '2084')>२०८४</option>
                </select>
            </form>
        </div>
    </div>
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
            <tr>
                <th class="px-4 py-3">Holiday</th>
                <th class="px-4 py-3">BS Date</th>
                <th class="px-4 py-3">AD Date</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse ($holidays as $holiday)
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-900">
                        {{ $holiday->title }}
                        @if ($holiday->description)
                            <div class="text-xs font-normal text-slate-500">{{ $holiday->description }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-slate-700">{{ $holiday->bs_date }}</td>
                    <td class="px-4 py-3 font-mono text-slate-600">{{ $holiday->ad_date?->format('Y-m-d') }}</td>
                    <td class="px-4 py-3 text-slate-700">{{ $holiday->getHolidayTypeDisplay() }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $holiday->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $holiday->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <details>
                                <summary class="cursor-pointer text-xs font-medium text-indigo-700">Edit</summary>
                                <form method="POST" action="{{ route('setup.public-holidays.update', $holiday) }}" class="mt-2 min-w-64 space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="list_bs_year" value="{{ $selectedBsYear }}">
                                    <input required name="title" type="text" value="{{ $holiday->title }}" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <input required name="bs_year" type="number" min="2000" max="2100" value="{{ $holiday->bs_year }}" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <input required name="bs_date" type="text" value="{{ $holiday->bs_date }}" placeholder="BS date, e.g. २०८३-०१-०१" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <select required name="holiday_type" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                        @foreach (['public' => 'Public Holiday', 'province' => 'Province Holiday', 'female_only' => 'Female Only', 'optional' => 'Optional'] as $type => $label)
                                            <option value="{{ $type }}" @selected($holiday->holiday_type === $type)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <textarea name="description" rows="2" class="w-full rounded border border-slate-300 px-2 py-1 text-xs" placeholder="Description">{{ $holiday->description }}</textarea>
                                    <button type="submit" class="rounded bg-indigo-600 px-3 py-1 text-xs font-semibold text-white">Save</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('setup.public-holidays.toggle', $holiday) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="list_bs_year" value="{{ $selectedBsYear }}">
                                <button type="submit" class="text-xs font-medium text-slate-700 hover:text-slate-900">{{ $holiday->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                            <form method="POST" action="{{ route('setup.public-holidays.destroy', $holiday) }}" onsubmit="return confirm('Delete this holiday?')">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="list_bs_year" value="{{ $selectedBsYear }}">
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">No public holidays found for this filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

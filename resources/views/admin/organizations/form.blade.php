@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New organization' : 'Edit organization')
@section('subtitle', 'External partner realm')

@section('content')
    <div class="max-w-2xl">
        <form method="POST"
              action="{{ $mode === 'create' ? route('panel.organizations.store') : route('panel.organizations.update', $organization->org_id) }}"
              class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create organization' : 'Update organization' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Organizations are separate from platform users. Accounts and subscriptions are added after saving.</p>
                </div>
            </div>

            <div class="space-y-4 p-5">
                @if ($mode === 'edit')
                    <div>
                        <label class="label">Organization ID</label>
                        <input value="{{ $organization->org_id }}" class="input mono" readonly>
                    </div>
                @endif
                <div>
                    <label class="label" for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name', $organization->name) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="name_ar">Arabic name</label>
                    <input id="name_ar" name="name_ar" value="{{ old('name_ar', $organization->name_ar) }}" class="input" dir="rtl">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="state">State</label>
                        <select id="state" name="state" class="input">
                            @foreach (\App\Models\Org::states() as $state)
                                <option value="{{ $state }}" @selected(old('state', $organization->state ?? 'active') === $state)>{{ ucfirst($state) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="legacy_org_id">Legacy org id</label>
                        <input id="legacy_org_id" name="legacy_org_id" value="{{ old('legacy_org_id', $organization->legacy_org_id) }}" class="input mono" placeholder="Optional, for import traceability">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ url()->previous() }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create organization' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection

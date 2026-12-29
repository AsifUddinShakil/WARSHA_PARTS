@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New QA case' : 'Edit QA case')
@section('subtitle', 'Test case details, runs, and tickets')

@section('content')
    <div class="max-w-4xl space-y-6">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.qa.store') : route('panel.qa.update', $case) }}" class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create QA case' : 'Update QA case' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Case number is allocated transactionally on creation. Use " - " to separate view levels.</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @if ($mode === 'edit')
                    <div class="sm:col-span-2">
                        <label class="label">Case no</label>
                        <input value="{{ $case->case_no ?? 'Not assigned' }}" class="input font-mono" readonly>
                    </div>
                @endif
                <div>
                    <label class="label" for="product">Product</label>
                    <input id="product" name="product" value="{{ old('product', $case->product) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="view">View</label>
                    <input id="view" name="view" value="{{ old('view', $case->view) }}" class="input" placeholder="Catalog - Parts - List" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="test">Test</label>
                    <input id="test" name="test" value="{{ old('test', $case->test) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="feature_name">Feature name</label>
                    <input id="feature_name" name="feature_name" value="{{ old('feature_name', $case->feature_name) }}" class="input">
                </div>
                <div>
                    <label class="label" for="feature_url">Feature URL</label>
                    <input id="feature_url" name="feature_url" value="{{ old('feature_url', $case->feature_url) }}" class="input">
                </div>
                <div>
                    <label class="label" for="release_version">Release version</label>
                    <input id="release_version" name="release_version" value="{{ old('release_version', $case->release_version) }}" class="input">
                </div>
                <div>
                    <label class="label" for="priority">Priority</label>
                    <select id="priority" name="priority" class="input">
                        @foreach (['L' => 'L - Low', 'M' => 'M - Medium', 'H' => 'H - High', 'C' => 'C - Critical'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('priority', $case->priority) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="steps">Steps</label>
                    <textarea id="steps" name="steps" rows="4" class="input">{{ old('steps', $case->steps) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="expected">Expected</label>
                    <textarea id="expected" name="expected" rows="4" class="input">{{ old('expected', $case->expected) }}</textarea>
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.qa.index') }}" class="btn btn-ghost btn-sm">Back</a>
                <button type="submit" class="btn btn-primary btn-sm">{{ $mode === 'create' ? 'Create case' : 'Save changes' }}</button>
            </div>
        </form>

        @if ($mode === 'edit')
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="card">
                    <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Test runs</h3><p class="text-xs text-slate-500 dark:text-slate-400">{{ $case->runs->count() }} recorded</p></div></div>
                    <div class="space-y-4 p-5">
                        <form method="POST" action="{{ route('panel.qa.runs.store', $case) }}" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                            @csrf
                            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                <input type="hidden" name="is_passed" value="0">
                                <input type="checkbox" name="is_passed" value="1" class="rounded border-slate-300 text-brand-600">
                                Passed
                            </label>
                            <textarea name="remark" class="input" rows="2" placeholder="Remark"></textarea>
                            <input name="vid_url" class="input" placeholder="Video URL">
                            <input name="evidence" type="file" class="input">
                            <button class="btn btn-primary btn-sm" type="submit">Record run</button>
                        </form>
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead><tr><th>Passed</th><th>Tester</th><th>Remark</th><th>Date</th></tr></thead>
                                <tbody>
                                    @forelse ($case->runs as $run)
                                        <tr>
                                            <td>@include('admin.partials.status-badge', ['active' => $run->is_passed])</td>
                                            <td class="text-xs">{{ $run->tester ?? 'system' }}</td>
                                            <td class="text-xs">{{ \Illuminate\Support\Str::limit($run->remark ?? '—', 60) }}</td>
                                            <td class="text-xs">{{ optional($run->created_at)?->toDateTimeString() }}</td>
                                        </tr>
                                    @empty
                                        @include('admin.partials.empty-row', ['colspan' => 4, 'message' => 'No test runs recorded.'])
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Tickets &amp; case number</h3></div></div>
                    <div class="space-y-4 p-5">
                        <form method="POST" action="{{ route('panel.qa.tickets.store', $case) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="min-w-[12rem] flex-1">
                                <label class="label" for="ticket_url">Ticket URL</label>
                                <input id="ticket_url" name="url" class="input" required placeholder="https://...">
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Add ticket</button>
                        </form>

                        @if (! $case->case_no)
                            <form method="POST" action="{{ route('panel.qa.resolve-number', $case) }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm" type="submit">Allocate case number</button>
                            </form>
                        @endif

                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead><tr><th>Provider</th><th>URL</th></tr></thead>
                                <tbody>
                                    @forelse ($case->tickets as $ticket)
                                        <tr>
                                            <td class="text-xs">{{ $ticket->provider }}</td>
                                            <td class="text-xs"><a href="{{ $ticket->url }}" target="_blank" class="text-brand-600 hover:underline">{{ $ticket->url }}</a></td>
                                        </tr>
                                    @empty
                                        @include('admin.partials.empty-row', ['colspan' => 2, 'message' => 'No tickets linked.'])
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

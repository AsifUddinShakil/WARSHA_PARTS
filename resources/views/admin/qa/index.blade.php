@extends('admin.layouts.app')

@section('title', 'QA')
@section('subtitle', 'Quality Assurance dashboard, cases, runs, and tree')

@section('content')
    <div class="space-y-6">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Quality Assurance Dashboard</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $viewSummary['total_views'] }} views · {{ $viewSummary['total_cases'] }} cases · {{ $viewSummary['total_tests'] }} tests</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('panel.qa.logs') }}" class="btn btn-ghost btn-sm">Logs</a>
                    <a href="{{ route('panel.qa.create') }}" class="btn btn-primary btn-sm">New case</a>
                </div>
            </div>

            <form method="GET" action="{{ route('panel.qa.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4 dark:border-slate-800">
                <div class="w-56">
                    <label class="label" for="dash-product">Product*</label>
                    <select id="dash-product" name="product" class="input" required>
                        <option value="__all__" @selected($filters['product'] === '__all__')>Show all</option>
                        @foreach ($options['products'] as $product)
                            <option value="{{ $product }}" @selected($filters['product'] === $product)>{{ $product }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-40">
                    <label class="label" for="from">From</label>
                    <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="input">
                </div>
                <div class="w-40">
                    <label class="label" for="to">To</label>
                    <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="input">
                </div>
                <div class="w-32">
                    <label class="label" for="per_page">Items per page</label>
                    <select id="per_page" name="per_page" class="input">
                        @foreach ([10, 11, 25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected((int) $filters['per_page'] === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="top_view" value="{{ $filters['top_view'] }}">
                <input type="hidden" name="release_version" value="{{ $filters['release_version'] }}">
                <input type="hidden" name="priority" value="{{ $filters['priority'] }}">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <input type="hidden" name="search" value="{{ $filters['search'] }}">
                <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.qa.index') }}">Reset</a>
            </form>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Test count <span class="text-[10px] font-normal text-slate-400">0.1 - 1.0</span></th>
                            <th>View</th>
                            <th>Subviews</th>
                            <th>Cases</th>
                            <th>Tests</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($viewSummary['rows'] as $row)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-0.5" title="Test count distribution (2 - 10)">
                                        @foreach ($row['test_count_intensity'] as $intensity)
                                            <span class="h-4 w-3 rounded-sm bg-brand-600" style="opacity: {{ $intensity }}"></span>
                                        @endforeach
                                    </div>
                                    <div class="mt-1 flex gap-0.5 text-[9px] text-slate-400">
                                        @foreach ($viewSummary['test_count_buckets'] as $bucket)
                                            <span class="w-3 text-center">{{ $bucket }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('panel.qa.index', array_filter(['product' => $row['product'], 'from' => $filters['from'], 'to' => $filters['to'], 'per_page' => $filters['per_page'], 'top_view' => $row['view']])) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">
                                        {{ $row['view'] }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">{{ $row['product'] }}</div>
                                </td>
                                <td class="text-xs">{{ $row['subviews_count'] }}</td>
                                <td class="text-xs">{{ $row['cases_count'] }}</td>
                                <td class="text-xs font-semibold">{{ $row['tests_count'] }}</td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 5, 'message' => 'No dashboard data.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4 dark:border-slate-800">
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $viewSummary['rows']->firstItem() ?? 0 }} - {{ $viewSummary['rows']->lastItem() ?? 0 }} of {{ $viewSummary['rows']->total() }}</span>
                {{ $viewSummary['rows']->links() }}
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Test cases</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Total Cases: {{ $cases->total() }} · {{ $dashboard['total_runs'] }} runs</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('panel.qa.logs') }}" class="btn btn-ghost btn-sm">Logs</a>
                    <a href="{{ route('panel.qa.create') }}" class="btn btn-primary btn-sm">Add case</a>
                </div>
            </div>

            <form method="GET" action="{{ route('panel.qa.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4 dark:border-slate-800">
                <div class="w-44">
                    <label class="label" for="cases-product">Product</label>
                    <select id="cases-product" name="product" class="input">
                        <option value="__all__" @selected($filters['product'] === '__all__')>Show all</option>
                        @foreach ($options['products'] as $product)
                            <option value="{{ $product }}" @selected($filters['product'] === $product)>{{ $product }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-36">
                    <label class="label" for="release_version">Release</label>
                    <select id="release_version" name="release_version" class="input">
                        <option value="">Show all</option>
                        @foreach ($options['releases'] as $release)
                            <option value="{{ $release }}" @selected($filters['release_version'] === $release)>{{ $release }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[12rem] flex-1">
                    <label class="label" for="top_view">View</label>
                    <select id="top_view" name="top_view" class="input">
                        <option value="">Show all</option>
                        @foreach ($options['views'] as $view)
                            <option value="{{ $view }}" @selected($filters['top_view'] === $view)>{{ $view }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[12rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] }}" class="input" placeholder="Case no, test, view, or feature">
                </div>
                <div class="w-28">
                    <label class="label" for="priority">Priority</label>
                    <select id="priority" name="priority" class="input">
                        <option value="">All</option>
                        @foreach (['L', 'M', 'H', 'C'] as $priority)
                            <option value="{{ $priority }}" @selected($filters['priority'] === $priority)>{{ $priority }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-32">
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="input">
                        <option value="">All</option>
                        <option value="untested" @selected($filters['status'] === 'untested')>Untested</option>
                        <option value="passed" @selected($filters['status'] === 'passed')>Tested</option>
                    </select>
                </div>
                <input type="hidden" name="from" value="{{ $filters['from'] }}">
                <input type="hidden" name="to" value="{{ $filters['to'] }}">
                <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.qa.index') }}">Reset</a>
            </form>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>View</th>
                            <th>Test case</th>
                            <th>Priority</th>
                            <th>Release</th>
                            <th>Total tests</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cases as $case)
                            <tr x-data="{ testOpen: false }">
                                <td class="text-xs text-slate-600 dark:text-slate-300">{{ $case->view }}</td>
                                <td class="font-medium text-slate-900 dark:text-white">
                                    <div>{{ $case->test }}</div>
                                    <div class="text-[11px] font-normal text-slate-400">{{ $case->case_no ?? '—' }} · {{ $case->product }}</div>
                                </td>
                                <td>@include('admin.partials.priority-badge', ['priority' => $case->priority])</td>
                                <td class="text-xs">{{ $case->release_version ?: '—' }}</td>
                                <td class="text-xs">{{ $case->runs_count }} <span class="text-slate-400">({{ $case->passed_runs_count }} passed)</span></td>
                                <td class="text-end">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="btn btn-primary btn-sm" @click="testOpen = true">Test</button>
                                        <a href="{{ route('panel.qa.edit', $case) }}" class="btn btn-ghost btn-sm">Update</a>
                                        @include('admin.partials.delete-form', [
                                            'action' => route('panel.qa.destroy', $case),
                                            'confirm' => 'Delete this QA case?',
                                        ])
                                    </div>

                                    <div x-cloak x-show="testOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                        <div class="absolute inset-0 bg-slate-900/60" @click="testOpen = false"></div>
                                        <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900" x-transition>
                                            <div class="mb-4 flex items-start justify-between gap-4">
                                                <div>
                                                    <h3 class="text-base font-bold text-slate-900 dark:text-white">QA - Test Case</h3>
                                                    <p class="mono text-xs text-slate-500 dark:text-slate-400">{{ $case->case_no ?? '—' }}</p>
                                                </div>
                                                <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" @click="testOpen = false" aria-label="Close">
                                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                                </button>
                                            </div>

                                            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                                <div class="text-xs font-semibold text-brand-600 dark:text-brand-400">{{ $case->product }} / {{ $case->view }}</div>
                                                <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $case->test }}</div>
                                                <div class="mt-2 flex flex-wrap gap-3 text-xs text-slate-500 dark:text-slate-400">
                                                    <span>Priority: {{ $case->priority }}</span>
                                                    <span>Release: {{ $case->release_version ?: '—' }}</span>
                                                    <span>Total tests: {{ $case->runs_count }} ({{ $case->passed_runs_count }} passed)</span>
                                                </div>
                                                @if ($case->steps)
                                                    <div class="mt-3">
                                                        <div class="label">Steps</div>
                                                        <div class="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-xs text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $case->steps }}</div>
                                                    </div>
                                                @endif
                                                @if ($case->expected)
                                                    <div class="mt-3">
                                                        <div class="label">Expected</div>
                                                        <div class="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-xs text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $case->expected }}</div>
                                                    </div>
                                                @endif
                                            </div>

                                            <form method="POST" action="{{ route('panel.qa.runs.store', $case) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="label" for="feedback-{{ $case->test_id }}">Feedback</label>
                                                    <textarea id="feedback-{{ $case->test_id }}" name="remark" rows="3" class="input" placeholder="Feedback"></textarea>
                                                </div>
                                                <div>
                                                    <label class="label" for="vid-{{ $case->test_id }}">Video Url (Optional)</label>
                                                    <input id="vid-{{ $case->test_id }}" name="vid_url" class="input" placeholder="https://...">
                                                </div>
                                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                                    <input type="hidden" name="is_passed" value="0">
                                                    <input type="checkbox" name="is_passed" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                                    Passed?
                                                </label>
                                                <div>
                                                    <label class="label" for="photo-{{ $case->test_id }}">Upload photo</label>
                                                    <input id="photo-{{ $case->test_id }}" name="evidence" type="file" accept=".jpeg,.jpg,.png,.gif,image/jpeg,image/png,image/gif" class="input">
                                                    <p class="mt-1 text-[11px] text-slate-400">3 MB max · jpeg, png, gif, jpg</p>
                                                </div>
                                                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-800">
                                                    <button type="button" class="btn btn-ghost" @click="testOpen = false">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Send</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 6, 'message' => 'No QA cases found.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $cases->links() }}</div>
        </div>

        <div class="card">
            <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Dashboard tree</h2><p class="text-xs text-slate-500 dark:text-slate-400">{{ $dashboard['total_cases'] }} cases across {{ count($dashboard['products']) }} products</p></div></div>
            <div class="space-y-4 p-5">
                @forelse ($dashboard['products'] as $product)
                    <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $product['name'] }} <span class="text-xs font-normal text-slate-400">({{ $product['cases_count'] }} cases · {{ $product['runs_count'] }} runs)</span></div>
                        @foreach ($product['views'] as $viewName => $node)
                            @include('admin.qa.tree-node', ['node' => $node])
                        @endforeach
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No dashboard data.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

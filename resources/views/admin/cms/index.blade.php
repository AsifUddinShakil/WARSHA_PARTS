@extends('admin.layouts.app')

@section('title', 'CMS')
@section('subtitle', 'Product → page → section → template hierarchy and versioned data')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Create node</h2><p class="text-xs text-slate-500 dark:text-slate-400">IDs are generated as UUIDs on the server.</p></div></div>
                <div class="space-y-5 p-5">
                    <form method="POST" action="{{ route('panel.cms.nodes.store', 'products') }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        @csrf
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-500">New product</div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="name_en" class="input" placeholder="Product name (EN)" required>
                            <input name="name_ar" dir="rtl" class="input" placeholder="Product name (AR)">
                        </div>
                        <button class="btn btn-primary btn-sm" type="submit">Create product</button>
                    </form>

                    <form method="POST" action="{{ route('panel.cms.nodes.store', 'pages') }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        @csrf
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-500">New page</div>
                        <select name="product_id" class="input" required>
                            <option value="">Select product</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->product_id }}">{{ $product->name_en }}</option>
                            @endforeach
                        </select>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="name_en" class="input" placeholder="Page name (EN)" required>
                            <input name="name_ar" dir="rtl" class="input" placeholder="Page name (AR)">
                        </div>
                        <button class="btn btn-primary btn-sm" type="submit">Create page</button>
                    </form>

                    <form method="POST" action="{{ route('panel.cms.nodes.store', 'sections') }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        @csrf
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-500">New section</div>
                        <select name="page_id" class="input" required>
                            <option value="">Select page</option>
                            @foreach ($pages as $page)
                                <option value="{{ $page->page_id }}">{{ $page->name_en }}</option>
                            @endforeach
                        </select>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="name_en" class="input" placeholder="Section name (EN)" required>
                            <input name="name_ar" dir="rtl" class="input" placeholder="Section name (AR)">
                        </div>
                        <input name="position" type="number" min="0" value="0" class="input" placeholder="Position">
                        <button class="btn btn-primary btn-sm" type="submit">Create section</button>
                    </form>

                    <form method="POST" action="{{ route('panel.cms.nodes.store', 'templates') }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        @csrf
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-500">New template</div>
                        <select name="section_id" class="input" required>
                            <option value="">Select section</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->section_id }}">{{ $section->name_en }}</option>
                            @endforeach
                        </select>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="name_en" class="input" placeholder="Template name (EN)" required>
                            <input name="name_ar" dir="rtl" class="input" placeholder="Template name (AR)">
                        </div>
                        <input name="required_items" class="input font-mono" placeholder="Required items (comma separated)">
                        <button class="btn btn-primary btn-sm" type="submit">Create template</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Hierarchy</h2><p class="text-xs text-slate-500 dark:text-slate-400">{{ $tree->count() }} products</p></div></div>
                <div class="space-y-4 p-5">
                    @forelse ($tree as $product)
                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $product->name_en }} <span class="text-xs font-normal text-slate-400">({{ $product->pages->count() }} pages)</span></div>
                                    @if ($product->name_ar)<div dir="rtl" class="text-xs text-slate-500">{{ $product->name_ar }}</div>@endif
                                </div>
                                <div class="flex items-center gap-2">
                                    @include('admin.partials.status-badge', ['active' => $product->is_active])
                                    @include('admin.partials.delete-form', ['action' => route('panel.cms.nodes.destroy', ['products', $product->product_id])])
                                </div>
                            </div>

                            @foreach ($product->pages as $page)
                                <div class="mt-3 ms-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 dark:border-slate-700 dark:bg-slate-800/40">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $page->name_en }} <span class="font-normal text-slate-400">({{ $page->sections->count() }} sections)</span></div>
                                        <div class="flex items-center gap-2">
                                            @include('admin.partials.status-badge', ['active' => $page->is_active])
                                            @include('admin.partials.delete-form', ['action' => route('panel.cms.nodes.destroy', ['pages', $page->page_id])])
                                        </div>
                                    </div>

                                    @foreach ($page->sections as $section)
                                        <div class="mt-2 ms-3 rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="text-xs font-semibold text-slate-800 dark:text-slate-100">#{{ $section->position }} {{ $section->name_en }}</div>
                                                <div class="flex items-center gap-2">
                                                    @include('admin.partials.status-badge', ['active' => $section->is_active])
                                                    @include('admin.partials.delete-form', ['action' => route('panel.cms.nodes.destroy', ['sections', $section->section_id])])
                                                </div>
                                            </div>

                                            @foreach ($section->templates as $template)
                                                <div class="mt-2 ms-3 rounded-lg border border-dashed border-slate-300 p-3 dark:border-slate-700">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $template->name_en }}</div>
                                                        <div class="flex items-center gap-2">
                                                            @include('admin.partials.status-badge', ['active' => $template->is_active])
                                                            @include('admin.partials.delete-form', ['action' => route('panel.cms.nodes.destroy', ['templates', $template->template_id])])
                                                        </div>
                                                    </div>
                                                    @if ($template->required_items)
                                                        <div class="mt-1 text-[11px] text-slate-500">Required: {{ implode(', ', (array) $template->required_items) }}</div>
                                                    @endif
                                                    @if ($template->data->isNotEmpty())
                                                        <div class="mt-1 text-[11px] text-slate-500">Latest v{{ $template->data->first()->version }}:
                                                            <pre class="mt-1 whitespace-pre-wrap break-words rounded bg-slate-100 p-2 font-mono text-[11px] text-slate-700 dark:bg-slate-800 dark:text-slate-200" dir="auto">{{ json_encode($template->data->first()->present_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre>
                                                        </div>
                                                    @endif
                                                    <form method="POST" action="{{ route('panel.cms.templates.data.store', $template) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                                        @csrf
                                                        <input name="present_data_json" class="input flex-1 font-mono text-xs" placeholder='{"key":"value"}' required>
                                                        <button class="btn btn-ghost btn-sm" type="submit">Save data</button>
                                                    </form>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">No CMS products found.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Recent audit log</h2></div></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Action</th><th>Entity</th><th>Actor</th><th>Occurred at</th></tr></thead>
                    <tbody>
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="font-mono text-xs">{{ $log->action }}</td>
                                <td class="text-xs">{{ $log->entity }} · {{ $log->entity_id }}</td>
                                <td class="text-xs">{{ $log->actor ?? 'system' }}</td>
                                <td class="text-xs">{{ optional($log->occurred_at)?->toDateTimeString() }}</td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 4, 'message' => 'No audit entries.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

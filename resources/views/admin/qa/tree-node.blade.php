@php($nodeName = is_array($node) && isset($node['name']) ? $node['name'] : (string) $node)
<div class="mt-2 ms-3 border-s border-slate-200 ps-3 dark:border-slate-700">
    @if (is_array($node) && isset($node['cases_count']))
        <div class="text-xs font-semibold text-slate-700 dark:text-slate-200">
            {{ $nodeName }} <span class="font-normal text-slate-400">({{ $node['cases_count'] }} cases · {{ $node['runs_count'] }} runs)</span>
        </div>
        @foreach ($node['children'] ?? [] as $childName => $child)
            @include('admin.qa.tree-node', ['node' => $child])
        @endforeach
        @foreach ($node['cases'] ?? [] as $case)
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                <a href="{{ route('panel.qa.edit', $case['test_id']) }}" class="hover:text-brand-600">
                    {{ $case['case_no'] ?? '—' }} · {{ $case['test'] }}
                </a>
                @include('admin.partials.priority-badge', ['priority' => $case['priority']])
            </div>
        @endforeach
    @else
        <div class="text-xs text-slate-600 dark:text-slate-300">{{ $nodeName }}</div>
    @endif
</div>

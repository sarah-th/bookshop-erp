<x-filament-panels::page>
    <style>
        .rpt-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; overflow-x: auto; }
        .rpt-meta { display: flex; flex-wrap: wrap; gap: 0.5rem 1.5rem; padding: 0.85rem 1rem; font-size: 0.85rem; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
        .rpt-meta strong { color: #111827; }
        .rpt-card .report-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        .rpt-card .report-table th { background: #f9fafb; color: #374151; font-weight: 600; padding: 0.7rem 1rem; text-align: start; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .rpt-card .report-table td { padding: 0.6rem 1rem; border-bottom: 1px solid #f3f4f6; color: #111827; }
        .rpt-card .report-table .num { text-align: end; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .rpt-card .report-table tr.emphasis td { font-weight: 600; background: #f9fafb; }
        .rpt-card .report-table .empty { text-align: center; color: #6b7280; padding: 2rem 1rem; }
        .rpt-card .report-table tfoot td { background: #f9fafb; font-weight: 700; border-top: 2px solid #e5e7eb; border-bottom: 0; }

        .dark .rpt-card { background: #18181b; border-color: #3f3f46; }
        .dark .rpt-meta { color: #a1a1aa; border-color: #3f3f46; }
        .dark .rpt-meta strong, .dark .rpt-card .report-table td { color: #f4f4f5; }
        .dark .rpt-card .report-table th, .dark .rpt-card .report-table tfoot td, .dark .rpt-card .report-table tr.emphasis td { background: #27272a; color: #e4e4e7; border-color: #3f3f46; }
        .dark .rpt-card .report-table td { border-color: #27272a; }
    </style>

    {{ $this->form }}

    @if ($report = $this->report())
        <div class="rpt-card">
            <div class="rpt-meta">
                @foreach ($report->meta() as $label => $value)
                    <span>{{ $label }}: <strong>{{ $value }}</strong></span>
                @endforeach
            </div>

            @include('reports.partials.table', ['report' => $report])
        </div>
    @else
        <div class="rpt-card">
            <div class="rpt-meta">{{ __('Fill in the filters above to see the report.') }}</div>
        </div>
    @endif
</x-filament-panels::page>

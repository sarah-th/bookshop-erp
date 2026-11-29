{{-- Shared by every report page and its print view. Expects $report (App\Reports\TabularReport). --}}
@php
    $columns = $report->columns();
    $rows = $report->rows();
    $totals = $report->totals();
    $align = fn (array $column) => in_array($column['type'], ['money', 'number', 'percent'], true) ? 'num' : '';
@endphp

<table class="report-table">
    <thead>
        <tr>
            @foreach ($columns as $column)
                <th class="{{ $align($column) }}">{{ $column['label'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr @class(['emphasis' => $row['emphasis'] ?? false])>
                @foreach ($columns as $i => $column)
                    <td class="{{ $align($column) }}">{{ \App\Reports\TabularReport::format($row['cells'][$i] ?? null, $column['type']) }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($columns) }}" class="empty">{{ $report->emptyMessage() }}</td>
            </tr>
        @endforelse
    </tbody>
    @if ($totals !== null && $rows !== [])
        <tfoot>
            <tr>
                @foreach ($columns as $i => $column)
                    <td class="{{ $align($column) }}">{{ \App\Reports\TabularReport::format($totals[$i] ?? null, $column['type']) }}</td>
                @endforeach
            </tr>
        </tfoot>
    @endif
</table>

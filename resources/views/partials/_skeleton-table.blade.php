{{-- ── Skeleton table rows shown while page navigates ──────────────
     Usage: @include('partials._skeleton-table', ['cols' => 7, 'rows' => 8])
     Optional: skId (default 'ax-skeleton-body') for views with multiple tables
──────────────────────────────────────────────────────────────── --}}
@php $skCols = $cols ?? 6; $skRows = $rows ?? 8; $skId = $skId ?? 'ax-skeleton-body'; @endphp
<tbody id="{{ $skId }}" style="display:none;">
    @for($r = 0; $r < $skRows; $r++)
        <tr class="ax-skeleton-row">
            @for($c = 0; $c < $skCols; $c++)
                <td>
                    {{-- Vary widths to look natural --}}
                    @php
                        $w = [55,80,70,90,60,75,65,85][$c % 8];
                        if ($c === 0) $w = 70; // code col is consistent
                        if ($c === $skCols - 1) $w = 40; // action col narrower
                    @endphp
                    <span class="ax-skeleton-cell" style="width:{{ $w }}%;"></span>
                </td>
            @endfor
        </tr>
    @endfor
</tbody>

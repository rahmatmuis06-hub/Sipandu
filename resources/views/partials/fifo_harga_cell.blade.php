@php
    $isFifoActive = (bool) ($fifoEnabled ?? false);
    $fifoGroups = ($isFifoActive && is_object($item) && method_exists($item, 'getFifoPriceGroups'))
        ? $item->getFifoPriceGroups()
        : [];
    $isMultiPrice = count($fifoGroups) > 1;
    $col = $column ?? 'harga';
    $renderMode = $mode ?? 'web';
    $unitLabel = trim((string) ($satuan ?? ($item->satuan ?? '')));
@endphp

@if($col === 'total')
    @if($renderMode === 'pdf')
        <div style="font-weight: bold;">Rp {{ number_format($item->total ?? 0, 0, ',', '.') }}</div>
        @if($isMultiPrice)
            @foreach($fifoGroups as $idx => $g)
                <div style="font-size: 7.5pt; color: #475569; white-space: nowrap;">Harga {{ $idx + 1 }}: Rp {{ number_format($g['subtotal'], 0, ',', '.') }}</div>
            @endforeach
        @endif
    @else
        <div style="font-weight: 600;">Rp {{ number_format($item->total ?? 0, 0, ',', '.') }}</div>
        @if($isMultiPrice)
            <div style="margin-top: 2px;">
                @foreach($fifoGroups as $idx => $g)
                    <div style="font-size: 11px; color: #64748b; white-space: nowrap; font-weight: 400;">Harga {{ $idx + 1 }}: Rp {{ number_format($g['subtotal'], 0, ',', '.') }}</div>
                @endforeach
            </div>
        @endif
    @endif
@else
    @if($isMultiPrice)
        @if($renderMode === 'pdf')
            <div>
                <span style="display: inline-block; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 7.5pt; font-weight: bold; padding: 1px 4px; border-radius: 3px; margin-bottom: 2px;">FIFO ({{ count($fifoGroups) }} Harga)</span>
                @foreach($fifoGroups as $g)
                    <div style="font-size: 8pt; white-space: nowrap;">{{ number_format($g['qty'], 0, ',', '.') }}{{ $unitLabel !== '' ? ' ' . $unitLabel : '' }} x Rp {{ number_format($g['harga_satuan'], 0, ',', '.') }}</div>
                @endforeach
            </div>
        @else
            <div>
                <span style="display: inline-block; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 11px; font-weight: 600; padding: 1px 6px; border-radius: 4px; margin-bottom: 3px; white-space: nowrap;">FIFO ({{ count($fifoGroups) }} Harga)</span>
                @foreach($fifoGroups as $g)
                    <div style="font-size: 12px; color: #334155; white-space: nowrap; line-height: 1.4;">{{ number_format($g['qty'], 0, ',', '.') }}{{ $unitLabel !== '' ? ' ' . $unitLabel : '' }} × Rp {{ number_format($g['harga_satuan'], 0, ',', '.') }}</div>
                @endforeach
            </div>
        @endif
    @else
        Rp {{ number_format($item->harga ?? 0, 0, ',', '.') }}
    @endif
@endif

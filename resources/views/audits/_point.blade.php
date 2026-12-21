<strong>{{ $checklist->has($p->category) ? $checklist->category($p->category)['name'] : $p->category }}</strong>
<span class="tag sev-{{ $p->severity }}">{{ \App\Models\Point::SEVERITY_LABELS[$p->severity] ?? 'gravidade '.$p->severity }}</span>
@isset($confirmation)
    @if ($confirmation->isConfirmed($p))
        <span class="tag confirmed">confirmada</span>
    @else
        <span class="tag unconfirmed">não confirmada</span>
    @endif
@endisset
<div class="muted">
    @if ($p->reference)<span>{{ $p->reference }}</span>@endif
    @if ($p->hasCoordinates())
        @if (($coordinates ?? true) === 'approx')
            <span>GPS aproximado {{ number_format($p->latitude, 3, '.', '') }}, {{ number_format($p->longitude, 3, '.', '') }}</span>
        @elseif ($coordinates ?? true)
            <span>GPS {{ number_format($p->latitude, 5, '.', '') }}, {{ number_format($p->longitude, 5, '.', '') }}</span>
        @else
            <span>localização do celular</span>
        @endif
    @endif
</div>
@if ($p->note)<p>{{ $p->note }}</p>@endif

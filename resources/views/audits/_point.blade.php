<strong>{{ $checklist->has($p->category) ? $checklist->category($p->category)['name'] : $p->category }}</strong>
<span class="tag sev-{{ $p->severity }}">gravidade {{ $p->severity }}</span>
<div class="muted">
    @if ($p->reference)<span>{{ $p->reference }}</span>@endif
    @if ($p->hasCoordinates())<span>{{ number_format($p->latitude, 5, '.', '') }}, {{ number_format($p->longitude, 5, '.', '') }}</span>@endif
</div>
@if ($p->note)<p>{{ $p->note }}</p>@endif

@use('App\Reports\Panel')
@use('App\Models\Point')
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="utf-8"><title>Relatório da semana de {{ $report->period() }}</title></head>
<body style="font-family: Arial, sans-serif; color: #11131a; line-height: 1.45; max-width: 640px; margin: 0 auto; padding: 16px;">
<p style="color: #8a6d00; font-weight: bold; text-transform: uppercase; font-size: 12px; margin: 0;">Auditoria Noturna · relatório semanal</p>
<h1 style="font-size: 22px; margin: 4px 0 8px;">Semana de {{ $report->period() }}</h1>
<p style="margin: 0 0 12px;">{{ $report->new->count() }} {{ $report->new->count() === 1 ? 'auditoria nova' : 'auditorias novas' }} ·
    {{ $report->openCount() }} {{ $report->openCount() === 1 ? 'problema em aberto' : 'problemas em aberto' }}</p>
<p style="color: #555; font-size: 14px;">Auditorias de segurança noturna feitas a pé por moradores, pelo método da ONU-Habitat e da ONU Mulheres.
    Só entram auditorias publicadas. Os locais estão arredondados (uns 100 metros).</p>

@foreach ($report->bodies as $entry)
    <h2 style="font-size: 18px; border-bottom: 2px solid #11131a; padding-bottom: 4px; margin-top: 24px;">{{ $entry['body']['name'] }}</h2>
    @foreach (collect($entry['items'])->groupBy('neighborhood') as $neighborhood => $items)
        <h3 style="font-size: 15px; color: #555; margin: 14px 0 6px;">{{ $neighborhood }}</h3>
        <ul style="padding-left: 18px; margin: 0;">
            @foreach ($items as $item)
                <li style="margin: 0 0 8px;">@if ($item['new'])<strong style="color: #b00020;">NOVO</strong> @endif<strong>{{ $item['category'] }}</strong>
                    ({{ $item['whole'] !== null ? 'percepção do grupo no trecho todo: "'.$item['whole'].'"' : mb_strtolower(Point::SEVERITY_LABELS[$item['severity']]) }}{{ $item['confirmed'] ? ', confirmado por outra auditoria' : '' }}):
                    {{ $item['audit']->area_name }}@if ($item['place'] !== ''), {{ $item['place'] }}@endif.
                    @if ($item['note']){{ $item['note'] }}@endif
                    <br><span style="color: #555;">Desde {{ $item['since']->format('d/m/Y') }}{{ $item['days'] > 0 ? ', '.Panel::openFor($item['days'], 'aberto') : '' }}.
                    <a href="{{ route('audits.report', $item['audit']) }}">Relatório da rua</a></span></li>
            @endforeach
        </ul>
    @endforeach
@endforeach

@if ($report->cleared !== [])
    <h2 style="font-size: 18px; border-bottom: 2px solid #11131a; padding-bottom: 4px; margin-top: 24px;">Não marcados de novo</h2>
    <p style="color: #555; font-size: 14px;">Uma nova auditoria da mesma rua não marcou estes lugares outra vez. Pode ser que tenham sido resolvidos.</p>
    <ul style="padding-left: 18px;">
        @foreach ($report->cleared as $item)
            <li>{{ $item['neighborhood'] }}, {{ $item['audit']->area_name }}: {{ $item['category'] }}@if ($item['place'] !== ''), {{ $item['place'] }}@endif.</li>
        @endforeach
    </ul>
@endif

<p style="margin-top: 24px;"><a href="{{ route('weekly.show', $report->key()) }}">Ver o relatório completo</a> ·
    <a href="{{ route('panel.index') }}">Painel por bairro</a></p>
<p style="color: #777; font-size: 12px;">Enviado automaticamente pelo projeto Auditoria Noturna toda segunda-feira, só nas semanas com auditorias novas. Para deixar de receber, responda a este e-mail.</p>
</body>
</html>

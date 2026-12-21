@extends('layouts.app')
@use('App\Reports\Score')
@section('title', 'Relatório · '.$audit->area_name)
@section('main-class', 'report report-page')
@section('description', 'Relatório da caminhada noturna em '.$audit->area_name.': nota '.\App\Reports\Score::format($score->overall).' de 10 e os pedidos à prefeitura.')
@section('content')
    <header class="page-head report-head">
        <p class="no-print back-row"><a class="nav" href="{{ route('audits.show', $audit) }}">← voltar à auditoria</a></p>
        @if (session('finished'))
            <p class="notice no-print" role="status">Auditoria concluída. Abaixo está o link para compartilhar. Para publicar ou
                refazer, volte à <a href="{{ route('audits.show', $audit) }}">página da auditoria</a>.</p>
        @endif
        @if ($precise)
            {{-- The audit is finished: the home page no longer offers to continue it. --}}
            <span hidden data-resume-url="{{ route('audits.show', $audit) }}" data-resume-done="1"></span>
        @endif
        @if ($precise && ! $audit->is_demo)
            <div class="card share-link stack no-print">
                <label for="share-link"><strong>Link para compartilhar</strong>
                    <small class="hint">Só leitura, para o grupo do bairro ou a prefeitura. Quem abre vê o local arredondado (uns 100 metros).</small></label>
                <input type="text" id="share-link" readonly value="{{ route('audits.report', $audit) }}" onfocus="this.select()">
                <p class="share-actions">
                    <button type="button" class="button pill ghost copy" data-target="share-link" hidden>Copiar link para compartilhar</button>
                    <button type="button" class="button pill ghost" data-share="share-link" data-title="Auditoria noturna: {{ $audit->area_name }}" hidden>Compartilhar</button>
                </p>
            </div>
        @endif
        <p class="print-only print-meta">Auditoria Noturna · {{ route('audits.report', $audit) }} · impresso em {{ now()->format('d/m/Y H:i') }}</p>
        <p class="eyebrow">Relatório · {{ $audit->isRoute() ? 'relato de trajeto' : 'auditoria em grupo' }}</p>
        <h1 class="display"><span class="line">{{ $audit->area_name }}</span></h1>
        @php($pointCount = $audit->points->count())
        <p class="meta-row">
            <span>{{ $audit->walked_at->format($audit->isRoute() && ! $precise ? 'd/m/Y' : 'd/m/Y H:i') }}</span>
            @unless ($audit->isRoute())<span>{{ $audit->participants }} pessoas</span>@endunless
            <span>{{ $pointCount }} {{ $pointCount === 1 ? 'marcação' : 'marcações' }}</span>
            <span>{{ count($requests) }} {{ count($requests) === 1 ? 'pedido' : 'pedidos' }}</span>
        </p>
    </header>

    <section class="card overall score-hero" aria-labelledby="overall-title">
        <div class="gauge" style="--score: {{ $score->overall * 10 }}">
            <svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">
                <circle class="gauge-track" cx="60" cy="60" r="52"/>
                <circle class="gauge-fill" cx="60" cy="60" r="52"/>
            </svg>
            <p class="big"><span class="sr-only">Nota geral: </span>{{ Score::format($score->overall) }}<span class="sr-only"> de 10</span></p>
        </div>
        <div class="score-text">
            <h2 id="overall-title">Nota geral</h2>
            <p class="verdict"><strong>{{ $score->verdict() }}</strong></p>
            @if ($worst = $score->worst())
                <p class="muted">Pior critério: {{ $worst['name'] }}, {{ Score::format($worst['score']) }} de 10.</p>
            @endif
        </div>
    </section>

    @if ($comparison)
        <section class="card comparison report-section">
            <h2>Antes e depois</h2>
            <p>Esta é uma nova auditoria da mesma área. A
                <a href="{{ route('audits.report', $comparison->previous) }}">anterior</a> foi feita em
                {{ $comparison->previous->walked_at->format('d/m/Y') }}.</p>
            @if (! $audit->isRoute() && ! $comparison->previous->isRoute() && $audit->participants !== $comparison->previous->participants)
                <p class="muted">Desta vez {{ $audit->participants < $comparison->previous->participants ? 'caminharam menos' : 'caminharam mais' }}
                    pessoas ({{ $audit->participants }}, antes {{ $comparison->previous->participants }}). Com menos gente, é normal marcar menos,
                    então compare também o que o grupo achou.</p>
            @endif
            @php($cap = \App\Reports\Score::SERIOUS_CAP / 10)
            @if ($comparison->before->overall >= $cap && $comparison->after->overall >= $cap && $comparison->before->overall <= $cap + 0.0001 && $comparison->after->overall <= $cap + 0.0001)
                <p class="muted">A nota geral ficou no limite de 6 nas duas caminhadas, porque nas duas houve um lugar "Evito passar"
                    ou uma pior resposta. Veja na tabela o que mudou em cada critério.</p>
            @endif
            <p class="change">Nota geral: <strong>{{ Score::format($comparison->before->overall) }}</strong> →
                <strong>{{ Score::format($comparison->after->overall) }}</strong>
                <span class="delta {{ $comparison->overallChange() > 0 ? 'up' : ($comparison->overallChange() < 0 ? 'down' : '') }}">({{ $comparison->overallChange() > 0 ? '+' : '' }}{{ Score::format($comparison->overallChange()) }})</span></p>
            <div class="table-scroll"><table class="scores">
                @php($feltBoth = $comparison->previous->ratings && $audit->ratings)
                <thead><tr><th scope="col">Critério</th><th scope="col">Antes</th><th scope="col">Agora</th><th scope="col">Mudança</th></tr></thead>
                <tbody>
                @foreach ($comparison->criteria as $c)
                    <tr>
                        <th scope="row">{{ $c['name'] }}</th>
                        <td>{{ Score::format($c['before']) }}</td>
                        <td>{{ Score::format($c['after']) }}</td>
                        <td class="delta {{ $c['change'] > 0 ? 'up' : ($c['change'] < 0 ? 'down' : '') }}">{{ $c['change'] > 0 ? '+' : '' }}{{ Score::format($c['change']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @if ($feltBoth)
                <h3>{{ $audit->isRoute() ? 'O que você achou' : 'O que o grupo achou' }}</h3>
                <ul class="felt-list">
                    @foreach ($comparison->criteria as $c)
                        @php($was = $comparison->previous->rating($c['id']))
                        @php($now = $audit->rating($c['id']))
                        <li><span>{{ $c['name'] }}</span>
                            <span class="felt-change {{ $was && $now ? ($now < $was ? 'up' : ($now > $was ? 'down' : '')) : '' }}">{{ $checklist->ratingLabel($c['id'], $was) ?? ($comparison->previous->answeredDontKnow($c['id']) ? 'não soube' : '–') }} → {{ $checklist->ratingLabel($c['id'], $now) ?? ($audit->answeredDontKnow($c['id']) ? 'não soube' : '–') }}</span></li>
                    @endforeach
                </ul>
            @endif
            @if ($comparison->previous->points->isEmpty())
                <p class="muted">A auditoria anterior não tinha marcações.</p>
            @else
                @php($total = $comparison->previous->points->count())
                <p>{{ $comparison->seenAgain }} de {{ $total }} {{ $total === 1 ? 'problema da auditoria anterior foi encontrado' : 'problemas da auditoria anterior foram encontrados' }} de novo.</p>
                @if ($comparison->notFoundAgain->isNotEmpty())
                    <h3>Não marcados desta vez</h3>
                    <p class="muted">Podem ter sido resolvidos, ou o grupo não passou por eles. Confira no local antes de dar por resolvido.</p>
                    <ol class="points point-cards">
                        @foreach ($comparison->notFoundAgain as $p)
                            <li class="sev-{{ $p->severity }}">@include('audits._point', ['p' => $p, 'confirmation' => null, 'coordinates' => $precise ?: 'approx'])</li>
                        @endforeach
                    </ol>
                @endif
            @endif
        </section>
    @endif

    <section class="report-section">
        <h2>Nota por critério</h2>
        <ul class="criteria-grid">
            @foreach ($score->criteria as $c)
                <li class="criterion {{ $c['score'] < 5 ? 'is-low' : ($c['score'] < 8 ? 'is-mid' : '') }}">
                    <span class="criterion-icon">@include('partials.category-icon', ['key' => $c['id']])</span>
                    <span class="criterion-name">{{ $c['name'] }}</span>
                    <span class="criterion-score"><strong>{{ Score::format($c['score']) }}</strong><span class="sr-only"> de 10</span></span>
                    <span class="bar" aria-hidden="true"><span style="width: {{ $c['score'] * 10 }}%"></span></span>
                    <span class="criterion-problems">{{ $c['problems'] === 0 ? 'nenhuma marcação' : $c['problems'].' '.($c['problems'] === 1 ? 'marcação' : 'marcações') }}</span>
                    @if ($felt = $checklist->ratingLabel($c['id'], $audit->rating($c['id'])))
                        <span class="felt"><span class="dot dot-{{ $audit->rating($c['id']) }}" aria-hidden="true"></span>{{ $audit->isRoute() ? 'Achei' : 'O grupo achou' }}: <strong>{{ $felt }}</strong></span>
                    @elseif ($audit->answeredDontKnow($c['id']))
                        <span class="felt"><span class="dot dot-0" aria-hidden="true"></span>{{ $audit->isRoute() ? 'Não soube dizer' : 'O grupo não soube dizer' }}. A nota vem só das marcações.</span>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="muted">Cada marcação tira 1, 2 ou 3,5 pontos do critério, pela gravidade. Um lugar marcado "Evito passar"
            deixa o critério em no máximo 4.
            @if ($audit->ratings) "O grupo achou" é a resposta ao concluir e também conta: a resposta do meio deixa o
                critério em no máximo 7, e a pior, em no máximo 4. @endif
            Com algum lugar "Evito passar" ou alguma pior resposta, a nota geral fica em no máximo 6.</p>
    </section>

    @if (count($requests) > 0)
        <section class="report-section">
            <h2>Pedidos à prefeitura</h2>
            <p class="muted no-print">Copie e envie pelo canal indicado. O aplicativo não envia nada.</p>
            @if (count($requests) > 1)
                <textarea hidden id="request-all" aria-hidden="true" readonly>{{ collect($requests)->pluck('text')->implode("\n\n----------\n\n") }}</textarea>
                <p class="no-print"><button type="button" class="button pill ghost copy" data-target="request-all" hidden>Copiar todos os pedidos num texto só</button></p>
            @endif
            @foreach ($requests as $i => $r)
                <article class="card request">
                    <header class="request-head">
                        <span class="request-number" aria-hidden="true">{{ $i + 1 }}</span>
                        <div>
                            <h3>{{ $r->body['name'] }}</h3>
                            <p class="muted">Enviar por: {{ $r->body['channel'] }}</p>
                            <p class="request-links no-print"><a href="https://www.1746.rio/" target="_blank" rel="noopener">Abrir o site do 1746</a>
                                <a href="tel:1746">Ligar para o 1746</a></p>
                        </div>
                    </header>
                    <textarea readonly rows="{{ min(40, max(6, substr_count($r->text, "\n") + 2)) }}" id="request-{{ $i }}" aria-label="Texto do pedido para {{ $r->body['name'] }}">{{ $r->text }}</textarea>
                    <pre class="print-only">{{ $r->text }}</pre>
                    <button type="button" class="button pill no-print copy" data-target="request-{{ $i }}" hidden>Copiar texto<span class="sr-only"> do pedido para {{ $r->body['name'] }}</span></button>
                </article>
            @endforeach
        </section>
    @else
        <p class="card">Nenhum problema marcado: não há pedidos a fazer.</p>
    @endif

    @php($located = $audit->points->values()->map(fn ($p, $i) => $p->hasCoordinates() ? [
        'number' => $i + 1, 'lat' => $precise ? $p->latitude : round($p->latitude, 3),
        'lon' => $precise ? $p->longitude : round($p->longitude, 3), 'severity' => $p->severity,
        'label' => $checklist->has($p->category) ? $checklist->category($p->category)['name'] : $p->category,
    ] : null)->filter()->values())
    @if ($located->isNotEmpty())
        <section class="report-section">
            <h2>Mapa</h2>
            <div id="map" class="map" hidden role="region" data-points='@json($located)'
                 aria-label="Mapa com {{ $located->count() }} {{ $located->count() === 1 ? 'marcação' : 'marcações' }} por GPS. A lista abaixo tem as mesmas marcações."></div>
            <p class="muted map-legend">Cinza: incomoda. Amarelo: preocupa. Vermelho: evito passar.</p>
        </section>
    @endif

    <section class="report-section">
        <h2>Marcações</h2>
        @if ($audit->points->isNotEmpty())
            @php($n = $audit->points->count())
            <p class="muted">{{ $confirmation->count() }} de {{ $n }} {{ $n === 1 ? 'marcação' : 'marcações' }} {{ $confirmation->count() === 1 ? 'confirmada' : 'confirmadas' }}.
                Confirmada é a que outra auditoria também marcou no mesmo lugar.</p>
        @endif
        <ol class="points point-cards">
            @foreach ($audit->points as $p)
                <li class="sev-{{ $p->severity }}">@include('audits._point', ['p' => $p, 'confirmation' => $confirmation, 'coordinates' => $precise ?: 'approx'])</li>
            @endforeach
        </ol>
    </section>

    <div class="no-print">@include('partials.emergency')</div>

    <p class="no-print report-actions">
        <button type="button" class="button primary pill" onclick="window.print()">Imprimir ou salvar em PDF</button>
    </p>
@endsection
@push('scripts')
    <script src="{{ asset('js/copy.js') }}" defer></script>
    @if ($located->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
        <script src="{{ asset('js/map.js') }}" defer></script>
    @endif
@endpush

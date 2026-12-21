@extends('layouts.app')
@use('App\Reports\Assessment')
@section('title', 'Relatório · '.$audit->area_name)
@section('main-class', 'report report-page')
@section('description', 'Relatório da caminhada noturna em '.$audit->area_name.': o que o grupo encontrou em cada item e os pedidos à prefeitura.')
@section('content')
    <header class="page-head report-head">
        <p class="no-print back-row"><a class="nav" href="{{ route('audits.show', $audit) }}">← voltar à auditoria</a></p>
        @if (session('finished'))
            @if ($audit->isPublished())
                <p class="notice no-print" role="status">Auditoria concluída e mandada para o relatório da semana. Ela vai para a prefeitura na segunda-feira, {{ \App\Reports\WeeklyReport::nextSend()->format('d/m') }}.</p>
            @else
                <p class="notice no-print" role="status">Auditoria concluída. Falta um passo para ela chegar à prefeitura: <a href="#send">mandar para o relatório da semana</a>, logo abaixo.</p>
            @endif
        @endif
        @if ($precise && session('unpublished'))
            <p class="notice no-print" role="status">Pronto, a auditoria saiu do painel e dos próximos relatórios. O link de leitura parou de funcionar para quem não tem o link de edição.</p>
        @endif
        @if ($precise && ! $audit->is_demo)
            <div class="card no-print">@include('partials.send-to-report', ['canEdit' => true])</div>
        @endif
        @if ($precise)
            {{-- The audit is finished: the home page no longer offers to continue it. --}}
            <span hidden data-resume-url="{{ route('audits.show', $audit) }}" data-resume-done="1"></span>
        @endif
        @if ($precise && ! $audit->is_demo && ! $audit->isWithdrawn())
            <div class="card share-link stack no-print">
                <label for="share-link"><strong>Link para compartilhar</strong>
                    <small class="hint">Só leitura, para mostrar {{ $audit->isRoute() ? 'a alguém' : 'ao grupo' }}. Quem abre vê o local arredondado (uns 100 metros) e só a data.</small></label>
                <input type="text" id="share-link" readonly value="{{ route('audits.report', $audit) }}" onfocus="this.select()">
                <p class="share-actions">
                    <button type="button" class="button pill ghost copy" data-target="share-link" hidden>Copiar link para compartilhar</button>
                    <button type="button" class="button pill ghost" data-share="share-link" data-title="Auditoria noturna: {{ $audit->area_name }}" hidden>Compartilhar</button>
                </p>
            </div>
        @endif
        <p class="print-only print-meta">Auditoria Noturna · {{ route('audits.report', $audit) }} · impresso em {{ now()->format('d/m/Y H:i') }}</p>
        {{-- A stranger never learns that one person walks this way alone. --}}
        @php($solo = $audit->isRoute() && $precise)
        @php($hidden = $audit->isRoute() && ! $precise)
        <p class="eyebrow">Relatório · {{ $solo ? 'relato de trajeto' : ($hidden ? 'auditoria' : 'auditoria em grupo') }}</p>
        <h1 class="display"><span class="line">{{ $audit->area_name }}</span></h1>
        @php($pointCount = $audit->points->count())
        <p class="meta-row">
            @if ($audit->neighborhood)<span>{{ $audit->neighborhood }}</span>@endif
            <span>{{ $audit->walked_at->format(! $precise ? 'd/m/Y' : 'd/m/Y H:i') }}</span>
            @unless ($audit->isRoute())<span>{{ $audit->participants }} pessoas</span>@endunless
            <span>{{ $pointCount }} {{ $pointCount === 1 ? 'marcação' : 'marcações' }}</span>
            <span>{{ count($requests) }} {{ count($requests) === 1 ? 'pedido' : 'pedidos' }}</span>
        </p>
    </header>

    <section class="card overall status-hero" aria-labelledby="overall-title">
        <h2 id="overall-title">Resumo</h2>
        <p class="verdict"><strong>{{ $assessment->verdict() }}</strong></p>
        <ul class="status-counts">
            @foreach ([Assessment::CRITICAL, Assessment::ATTENTION, Assessment::GOOD, Assessment::UNKNOWN] as $status)
                @if ($status !== Assessment::UNKNOWN || $assessment->count($status) > 0)
                    @php($n = $assessment->count($status))
                    <li class="status-count is-{{ $status }}"><strong>{{ $n }}</strong> <span>{{ Assessment::countLabel($status, $n) }}</span></li>
                @endif
            @endforeach
        </ul>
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
            @php($marksBefore = $comparison->previous->points->count())
            @php($marksNow = $audit->points->count())
            <p class="change">Marcações: <strong>{{ $marksBefore }}</strong> → <strong>{{ $marksNow }}</strong>.
                @if ($comparison->improved() || $comparison->worsened())
                    {{ $comparison->improved() }} {{ $comparison->improved() === 1 ? 'item melhorou' : 'itens melhoraram' }},
                    {{ $comparison->worsened() }} {{ $comparison->worsened() === 1 ? 'piorou' : 'pioraram' }}.
                @else
                    Nenhum item mudou de situação.
                @endif
            </p>
            <div class="table-scroll"><table class="scores">
                <thead><tr><th scope="col">Item</th><th scope="col">Antes</th><th scope="col">Agora</th><th scope="col">Marcações</th></tr></thead>
                <tbody>
                @foreach ($comparison->criteria as $c)
                    <tr>
                        <th scope="row">{{ $c['name'] }}</th>
                        <td><span class="status is-{{ $c['before'] }}">{{ Assessment::label($c['before']) }}</span></td>
                        <td><span class="status is-{{ $c['after'] }}">{{ Assessment::label($c['after']) }}</span>
                            @if ($c['change'] !== 0)<span class="delta {{ $c['change'] > 0 ? 'up' : 'down' }}">{{ $c['change'] > 0 ? 'melhorou' : 'piorou' }}</span>@endif</td>
                        <td>{{ $c['problemsBefore'] }} → {{ $c['problemsAfter'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @php($answered = fn ($a, $id) => $a->rating($id) !== null || $a->answeredDontKnow($id))
            @php($feltRows = array_filter($comparison->criteria, fn ($c) => $answered($comparison->previous, $c['id']) && $answered($audit, $c['id'])))
            @if ($feltRows)
                <h3>{{ $solo ? 'O que você achou' : ($hidden ? 'O que foi respondido no fim' : 'O que o grupo achou') }}</h3>
                <ul class="felt-list">
                    @foreach ($feltRows as $c)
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
                    <p class="muted">Podem ter sido resolvidos, ou {{ $solo ? 'você não passou' : ($hidden ? 'a caminhada não passou' : 'o grupo não passou') }} por eles. Confira no local antes de dar por resolvido.</p>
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
        <h2>Situação de cada item</h2>
        <ul class="criteria-grid">
            {{-- Worst first, so what needs action is at the top. --}}
            @foreach (collect($assessment->criteria)->sortByDesc(fn ($c) => Assessment::RANK[$c['status']] ?? 0) as $c)
                <li class="criterion is-{{ $c['status'] }}">
                    <span class="criterion-icon">@include('partials.category-icon', ['key' => $c['id']])</span>
                    <span class="criterion-name">{{ $c['name'] }}</span>
                    <span class="criterion-status"><span class="status is-{{ $c['status'] }}">{{ Assessment::label($c['status']) }}</span></span>
                    <span class="criterion-problems">{{ $c['problems'] === 0 ? 'nenhuma marcação' : $c['problems'].' '.($c['problems'] === 1 ? 'marcação' : 'marcações') }}</span>
                    @if ($c['problems'] > 0)
                        {{-- The marks set this item's status; an answer from older audits would only muddle it. --}}
                    @elseif ($felt = $checklist->ratingLabel($c['id'], $audit->rating($c['id'])))
                        <span class="felt"><span class="dot dot-{{ $audit->rating($c['id']) }}" aria-hidden="true"></span>{{ $solo ? 'Achei' : ($hidden ? 'Resposta' : 'O grupo achou') }}: <strong>{{ $felt }}</strong></span>
                    @elseif ($audit->answeredDontKnow($c['id']))
                        <span class="felt"><span class="dot dot-0" aria-hidden="true"></span>{{ $solo ? 'Não soube dizer' : ($hidden ? 'Sem resposta' : 'O grupo não soube dizer') }}.</span>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="muted">Item com marcação: fica crítico se alguma for "Evito passar" e em atenção nos outros casos.
            Item sem marcação: vale o que {{ $solo ? 'você respondeu' : ($hidden ? 'foi respondido' : 'o grupo respondeu') }} no fim (a resposta ruim é crítico,
            a do meio é atenção, a boa é bom, e "Não sei dizer" fica não avaliado).</p>
    </section>

    @if (count($requests) > 0)
        <section class="report-section">
            <h2>Pedidos à prefeitura</h2>
            <p class="muted no-print">Estes pedidos vão juntos no relatório da semana, se a auditoria for mandada para ele. Se quiser abrir um pedido você mesma no 1746, copie o texto pelo botão.</p>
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
                        </div>
                    </header>
                    <textarea readonly rows="{{ min(40, max(6, substr_count($r->text, "\n") + 2)) }}" id="request-{{ $i }}" aria-label="Texto do pedido para {{ $r->body['name'] }}">{{ $r->text }}</textarea>
                    <pre class="print-only">{{ $r->text }}</pre>
                    <div class="request-actions no-print">
                        @foreach ($r->services($checklist) as $service)
                            {{-- Without JS (or clipboard) it's a plain link; with it, the text is copied first. --}}
                            <a class="button pill {{ $loop->first ? 'primary' : 'ghost' }}" href="{{ $service['url'] }}" target="_blank" rel="noopener"
                               data-copy-open="request-{{ $i }}">Abrir no 1746{{ $service['name'] ? ': '.$service['name'] : '' }}</a>
                        @endforeach
                        <button type="button" class="button pill ghost copy" data-target="request-{{ $i }}" hidden>Só copiar o texto<span class="sr-only"> do pedido para {{ $r->body['name'] }}</span></button>
                        <a class="button pill ghost" href="tel:1746">Ligar para o 1746</a>
                    </div>
                    <p class="muted no-print request-hint" data-copy-open-hint hidden>O texto foi copiado. No site do 1746, entre com a sua conta, escolha o local e cole o texto na descrição.</p>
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
                 aria-label="Mapa com {{ $located->count() }} de {{ $audit->points->count() }} marcações, as que têm GPS. A lista abaixo tem todas, com os mesmos números."></div>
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

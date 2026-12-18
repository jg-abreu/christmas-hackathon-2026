@extends('layouts.app')
@section('title', 'Relatório · '.$audit->area_name)
@section('main-class', 'report')
@section('content')
    <p class="muted no-print"><a href="{{ route('audits.show', $audit) }}">← voltar à auditoria</a></p>
    <h1>{{ $audit->area_name }}</h1>
    <p class="muted">{{ $audit->isRoute() ? 'Relato de trajeto' : 'Auditoria em grupo' }} ·
        {{ $audit->walked_at->format('d/m/Y H:i') }}{{ $audit->isRoute() ? '' : ' · '.$audit->participants.' pessoas' }}</p>

    <section class="card overall">
        <p class="big">{{ $score->overall }}</p>
        <p>nota geral de 0 a 100, onde 100 é nenhum problema encontrado</p>
    </section>

    <section>
        <h2>Nota por critério</h2>
        <table class="scores">
            <thead><tr><th scope="col">Critério</th><th scope="col">Problemas</th><th scope="col">Nota</th></tr></thead>
            <tbody>
            @foreach ($score->criteria as $c)
                <tr>
                    <th scope="row">{{ $c['name'] }}</th>
                    <td>{{ $c['problems'] }}</td>
                    <td><span class="bar" aria-hidden="true"><span style="width: {{ $c['score'] }}%"></span></span>{{ $c['score'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="muted">Cada critério começa em 100 e perde 10, 20 ou 35 pontos por problema, conforme a gravidade
            (1, 2 ou 3). A nota geral é a média dos critérios.</p>
    </section>

    @if (count($requests) > 0)
        <section>
            <h2>Pedidos à prefeitura</h2>
            <p class="muted no-print">Um pedido por órgão responsável. Copie e envie pelo canal indicado. O app não
                envia nada sozinho.</p>
            @foreach ($requests as $i => $r)
                <article class="card request">
                    <h3>{{ $r->body['name'] }}</h3>
                    <p class="muted">Enviar por: {{ $r->body['channel'] }}</p>
                    <textarea readonly rows="10" id="request-{{ $i }}" aria-label="Texto do pedido">{{ $r->text }}</textarea>
                    <pre class="print-only">{{ $r->text }}</pre>
                    <button type="button" class="button no-print copy" data-target="request-{{ $i }}" hidden>Copiar texto</button>
                </article>
            @endforeach
        </section>
    @else
        <p>Nenhum problema marcado: não há pedidos a fazer.</p>
    @endif

    <section>
        <h2>Pontos marcados</h2>
        <ol class="points">
            @foreach ($audit->points as $p)
                <li>@include('audits._point', ['p' => $p])</li>
            @endforeach
        </ol>
    </section>

    <button type="button" class="button no-print" onclick="window.print()">Imprimir ou salvar em PDF</button>
@endsection
@push('scripts')
    <script src="{{ asset('js/copy.js') }}" defer></script>
@endpush

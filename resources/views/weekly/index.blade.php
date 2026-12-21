@extends('layouts.app')
@section('title', 'Relatórios da semana')
@section('main-class', 'report panel-page')
@section('description', 'Os relatórios semanais que a Auditoria Noturna manda para a prefeitura, com os problemas em aberto em cada bairro.')
@section('content')
    <header class="page-head">
        <p class="back-row"><a class="button pill ghost nav-button" href="{{ route('panel.index') }}"><span aria-hidden="true">←</span> Painel por bairro</a></p>
        <p class="eyebrow">Relatórios</p>
        <h1 class="display"><span class="line">Relatórios da semana</span></h1>
        <p class="lead">Toda segunda-feira o projeto manda à prefeitura um relatório por órgão e por bairro.</p>
        @include('partials.report-trial')
    </header>

    @if ($weeks === [])
        <p class="card">Ainda não há relatórios. O primeiro sai na segunda-feira depois da primeira auditoria publicada.</p>
    @else
        <ul class="panel-streets">
            @foreach ($weeks as $week)
                <li class="card">
                    <h2 class="panel-name"><a href="{{ route('weekly.show', $week->key()) }}">Semana de {{ $week->period() }}</a></h2>
                    @if ($week->isOpen())<p><span class="tag">em andamento: sai na segunda-feira, {{ $week->end->addDay()->format('d/m') }}</span></p>
                    @endif
                    <p class="meta-row">
                        <span>{{ $week->new->count() }} {{ $week->new->count() === 1 ? 'auditoria nova' : 'auditorias novas' }}</span>
                        <span>{{ $week->openCount() }} {{ $week->openCount() === 1 ? 'problema em aberto' : 'problemas em aberto' }}</span>
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
@endsection

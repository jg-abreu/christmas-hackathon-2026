@extends('layouts.app')
@section('title', 'Início')
@section('main-class', 'home')
@section('content')
    @php($demo = \App\Support\Demo::enabled() && \App\Support\Demo::entry())

    <section class="hero band-dark" aria-labelledby="hero-title">
        <div class="wrap hero-grid">
            <div class="hero-copy">
                <h1 id="hero-title" class="display">
                    <span class="line">Caminhe pela rua à noite.</span>
                    <span class="line accent">Transforme o medo em pedido.</span>
                </h1>
                <p class="lead">Rua escura, esquina cega, ponto de ônibus isolado: marque cada problema no celular, em
                    grupo ou no trajeto que você já faz. O app transforma os pontos em uma nota para a área e em
                    pedidos prontos para a prefeitura.</p>
                <div class="actions">
                    <a href="{{ route('audits.create') }}" class="button primary pill">Nova auditoria <span aria-hidden="true">→</span></a>
                    @if ($demo)
                        <a href="{{ route('demo') }}" class="button pill ghost">Ver um exemplo (dados fictícios)</a>
                    @endif
                </div>
                <ul class="badges">
                    <li>Sem conta e sem nome</li>
                    <li>Funciona no celular</li>
                </ul>
            </div>
            @include('partials.hero-street')
        </div>
    </section>

    <section class="band-light" aria-labelledby="how-title">
        <div class="wrap">
            <h2 id="how-title" class="display reveal">
                <span class="line">Três passos,</span>
                <span class="line accent">da calçada à prefeitura</span>
            </h2>
            <ol class="steps">
                <li class="step reveal">
                    <span class="step-n" aria-hidden="true">1</span>
                    <h3>Caminhe e marque</h3>
                    <p>Em cada ponto que incomoda, escolha o item do checklist e a gravidade. A localização vem do
                        celular ou de uma referência digitada.</p>
                </li>
                <li class="step reveal">
                    <span class="step-n" aria-hidden="true">2</span>
                    <h3>Receba a nota e os pedidos</h3>
                    <p>Ao concluir, cada item e a área ganham uma nota de 0 a 100, e cada órgão responsável ganha um
                        pedido pronto para colar no 1746.</p>
                </li>
                <li class="step reveal">
                    <span class="step-n" aria-hidden="true">3</span>
                    <h3>Refaça e compare</h3>
                    <p>Meses depois, caminhe de novo pela mesma área. O relatório mostra o antes e o depois de cada
                        item.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="band-dark" aria-labelledby="checklist-title">
        <div class="wrap">
            <h2 id="checklist-title" class="display reveal">
                <span class="line">O que você observa</span>
                <span class="line accent">no caminho</span>
            </h2>
            <p class="lead center reveal">Os itens vêm da auditoria de segurança das mulheres, criada em Toronto e
                usada pela ONU-Habitat em cidades do mundo todo.</p>
            <ul class="checklist-grid">
                @foreach (config('checklist.categories') as $key => $category)
                    <li class="reveal">
                        <div class="check-card">
                            @include('partials.category-icon', ['key' => $key])
                            <h3>{{ $category['name'] }}</h3>
                            <p>{{ $category['question'] }}</p>
                        </div>
                    </li>
                @endforeach
                <li class="reveal">
                    <div class="check-card severity-card">
                        <h3>Três níveis de gravidade</h3>
                        <ol class="levels">
                            <li><span class="dot dot-1" aria-hidden="true"></span>Incomoda</li>
                            <li><span class="dot dot-2" aria-hidden="true"></span>Preocupa</li>
                            <li><span class="dot dot-3" aria-hidden="true"></span>Evito passar</li>
                        </ol>
                    </div>
                </li>
            </ul>
        </div>
    </section>

    <section class="band-light" aria-labelledby="privacy-title">
        <div class="wrap split">
            <h2 id="privacy-title" class="display reveal">
                <span class="line">Feito para não</span>
                <span class="line accent">expor ninguém</span>
            </h2>
            <ul class="ticks privacy-card reveal">
                <li>Nenhuma conta, nome ou foto. Só os pontos que o grupo decide marcar.</li>
                <li>As auditorias não ficam listadas em lugar nenhum. Só quem tem o link vê.</li>
                <li>Os pontos aparecem depois que a caminhada termina, nunca durante.</li>
                <li>Notas com CPF, telefone, e-mail ou placa são recusadas.</li>
            </ul>
        </div>
    </section>

    <section class="band-dark closing" aria-labelledby="closing-title">
        <svg class="closing-lamp" viewBox="0 0 120 150" aria-hidden="true" focusable="false">
            <path d="M60 0v34" stroke="#a3a8b8" stroke-width="5" stroke-linecap="round"/>
            <path d="M38 34h44l-6 14H44z" fill="#a3a8b8"/>
            <ellipse class="closing-bulb" cx="60" cy="50" rx="13" ry="4" fill="#f5c542"/>
        </svg>
        <div class="closing-light" aria-hidden="true"></div>
        <div class="wrap center">
            <h2 id="closing-title" class="display reveal">
                <span class="line">A sua rua pode</span>
                <span class="line accent">ficar mais clara</span>
            </h2>
            <div class="actions center reveal">
                <a href="{{ route('audits.create') }}" class="button primary pill">Começar uma auditoria <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/reveal.js') }}" defer></script>
@endpush

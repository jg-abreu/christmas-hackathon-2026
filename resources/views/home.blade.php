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
                    <span class="line accent">Transforme o medo em solução.</span>
                </h1>
                <p class="lead">Uma auditoria é uma fiscalização a pé: você caminha pela rua e anota o que dá medo.
                    Faça em grupo ou no trajeto que você já faz e marque no celular cada lugar que preocupa, como um poste apagado ou um ponto de ônibus vazio. No fim, o aplicativo mostra o que está crítico
                    e escreve os pedidos para a prefeitura.</p>
                <p class="notice resume" data-resume-slot hidden>Você tem uma auditoria em andamento neste celular:
                    <strong data-resume-area></strong>. <a href="{{ route('home') }}">Continuar a auditoria <span aria-hidden="true">→</span></a></p>
                <div class="actions">
                    <a href="{{ route('audits.create') }}" class="button primary pill">Nova auditoria <span aria-hidden="true">→</span></a>
                    @if ($demo)
                        <a href="{{ route('demo') }}" class="button pill ghost">Ver um exemplo (dados fictícios)</a>
                    @endif
                    <a href="{{ route('panel.index') }}" class="button pill ghost">Ver o painel por bairro</a>
                </div>
                <ul class="badges">
                    <li>Sem cadastro e sem nome</li>
                    <li>Abre no navegador do celular, sem instalar nada</li>
                </ul>
            </div>
            @include('partials.hero-street')
        </div>
    </section>

    <section class="band-light" aria-labelledby="how-title">
        <div class="wrap">
            <h2 id="how-title" class="display reveal">
                <span class="line">Como funciona,</span>
                <span class="line accent">em três passos</span>
            </h2>
            <ol class="steps">
                <li class="step reveal">
                    <span class="step-n" aria-hidden="true">1</span>
                    <h3>Caminhe e marque</h3>
                    <p>Em cada lugar que te incomoda, escolha o item da lista e a gravidade. A localização vem do
                        celular, ou você escreve uma referência.</p>
                </li>
                <li class="step reveal">
                    <span class="step-n" aria-hidden="true">2</span>
                    <h3>Mande para o relatório da semana</h3>
                    <p>Ao concluir, cada item aparece como bom, em atenção ou crítico, e a auditoria vai para o relatório da semana:
                        toda segunda-feira o projeto junta as auditorias num relatório por bairro e manda para a prefeitura.</p>
                </li>
                <li class="step reveal">
                    <span class="step-n" aria-hidden="true">3</span>
                    <h3>Refaça e compare</h3>
                    <p>No mês seguinte, faça a mesma caminhada. O relatório compara as duas, item por item.</p>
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
            <p class="lead center reveal">Os itens vêm da auditoria de segurança das mulheres, criada em Toronto em
                1989 e usada pela ONU-Habitat e pela ONU Mulheres em várias cidades.</p>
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
                <li>Ninguém precisa criar conta, dar o nome ou mandar foto. O aplicativo guarda só os problemas marcados no caminho: o tipo, a gravidade e onde fica.</li>
                <li>A auditoria só aparece no painel e no relatório da semana depois que vocês concluem. Se tirarem do painel, o link de leitura também para de funcionar. Antes disso, só vê quem recebeu o link.</li>
                <li>No painel e no relatório, o local aparece arredondado (uns 100 metros) e só com a data, sem horário.</li>
                <li>Quem tem o link só vê as marcações depois que a caminhada termina.</li>
                <li>Observações com CPF, telefone, e-mail ou placa de carro são recusadas.</li>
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

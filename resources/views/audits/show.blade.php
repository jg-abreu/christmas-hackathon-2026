@extends('layouts.app')
@section('title', $audit->area_name)
@section('main-class', 'form-page audit-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">{{ $audit->isFinished() ? 'Auditoria concluída' : 'Passo 2 de 3 · caminhada em andamento' }}</p>
        <h1 class="display"><span class="line">{{ $audit->area_name }}</span></h1>
        <p class="meta-row">
            <span>{{ $audit->walked_at->format('d/m/Y H:i') }}</span>
            <span>{{ $audit->isRoute() ? 'no meu trajeto' : 'em grupo · '.$audit->participants.' pessoas' }}</span>
        </p>
    </header>

    @if ($canEdit && $editLink)
        <details class="card edit-link" @if (session('editLink') || $audit->isFinished()) open @endif>
            <summary><strong>Guarde o link de edição</strong>
                <span class="muted">{{ $audit->isFinished() ? 'para publicar e refazer' : ($audit->isRoute() ? 'para voltar a esta auditoria' : 'para quem caminha com você') }}</span></summary>
            @if ($audit->isFinished())
                <p>Com este link você publica a auditoria e a refaz no mês que vem, em qualquer celular. Não mande para quem não caminhou com você.</p>
            @elseif ($audit->isRoute())
                <p>É com este link que você volta a esta auditoria e refaz o trajeto no mês que vem. Não mande para ninguém:
                    quem abrir pode fazer e apagar marcações.</p>
            @else
                <p>Mande este link só para quem está caminhando com você: quem abrir pode fazer e apagar marcações.
                    Guarde também, porque é com ele que vocês refazem a caminhada no mês que vem.</p>
            @endif
            <input type="text" id="edit-link" readonly value="{{ $editLink }}" aria-label="Link de edição" onfocus="this.select()">
            <button type="button" class="button pill copy" data-target="edit-link" hidden>Copiar link</button>
        </details>
    @endif

    @if (! $canEdit && ! $audit->isFinished())
        <section class="card">
            <p>A caminhada ainda não terminou. As marcações aparecem aqui quando o grupo concluir a auditoria.</p>
        </section>
    @endif

    @if ($canEdit && ! $audit->isFinished())
        @if ($audit->isRoute())
            <p class="notice">Não pare nem desvie do caminho por causa do aplicativo. Marque rápido: a observação é
                opcional. Para corrigir uma marcação, remova e marque de novo quando estiver num lugar seguro.</p>
        @endif

        <section class="form-card mark-card">
            <h2>Marcar um problema</h2>
            @if (session('saved'))<p class="notice" role="status">Marcação salva.</p>@endif
            @error('limit')<p class="error" role="alert">{{ $message }}</p>@enderror

            <form action="{{ route('audits.points.store', $audit) }}" method="post" class="stack mark-form">
                @csrf
                <x-honeypot/>
                @if ($errors->any() && ! $errors->has('limit'))
                    <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta corrigir um campo.' : 'Falta corrigir '.$errors->count().' campos.' }} Veja as mensagens abaixo.</p>
                @endif
                <div class="mark-step" data-step="Categoria">
                <fieldset class="choices category-grid">
                    <legend>O que você encontrou?</legend>
                    @foreach ($checklist->categories() as $id => $c)
                        <label class="choice tile">
                            <input type="radio" name="category" value="{{ $id }}" required @checked(old('category') === $id)>
                            @include('partials.category-icon', ['key' => $id])
                            <span><strong>{{ $c['name'] }}</strong><small class="sr-only">{{ $c['question'] }}</small></span>
                        </label>
                    @endforeach
                    @error('category')<small class="error">{{ $message }}</small>@enderror
                </fieldset>
                </div>

                <div class="mark-step" data-step="Gravidade">
                <fieldset class="choices">
                    <legend>Qual a gravidade?</legend>
                    <div class="severity segmented">
                        @foreach ([1 => 'incomoda', 2 => 'preocupa', 3 => 'evito passar'] as $value => $label)
                            <label class="seg sev-{{ $value }}"><input type="radio" name="severity" value="{{ $value }}"
                                          @checked((int) old('severity', 2) === $value)> <span class="dot dot-{{ $value }}" aria-hidden="true"></span>{{ ucfirst($label) }}</label>
                        @endforeach
                    </div>
                    @error('severity')<small class="error">{{ $message }}</small>@enderror
                </fieldset>
                </div>

                <div class="mark-step" data-step="Onde" data-needs-place>
                <fieldset class="choices">
                    <legend>Onde fica?</legend>
                    <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                    <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                    <button type="button" class="button pill ghost" id="locate" hidden>Usar minha localização</button>
                    <small id="location-status" class="muted" aria-live="polite"></small>
                    @error('latitude')<small class="error">{{ $message }}</small>@enderror
                    <label>Referência
                        <input type="text" name="reference" id="reference" maxlength="200" value="{{ old('reference') }}"
                               placeholder="Em frente ao nº 120, esquina com a Rua Flor">
                    </label>
                    @error('reference')<small class="error">{{ $message }}</small>@enderror
                </fieldset>
                </div>

                <div class="mark-step" data-step="Observação">
                <label>Quer descrever? <small class="hint">Opcional</small>
                    <textarea name="note" id="note" maxlength="500" rows="3"
                              placeholder="Dois postes apagados seguidos, trecho de uns 50 metros">{{ old('note') }}</textarea>
                    <small class="muted">Descreva o lugar, não as pessoas. Nada de nomes, telefones ou placas.</small>
                    @error('note')<small class="error">{{ $message }}</small>@enderror
                </label>

                <button type="submit" class="button primary pill wide">Salvar marcação</button>
                </div>
            </form>
        </section>
    @endif

    @if (($canEdit || $audit->isFinished()) && $audit->points->isNotEmpty())
        <section id="points" class="points-section">
            <h2>{{ $audit->points->count() }} {{ $audit->points->count() === 1 ? 'marcação' : 'marcações' }}</h2>
            <ol class="points point-cards">
                @foreach ($audit->points as $p)
                    <li class="sev-{{ $p->severity }}">
                        @include('audits._point', ['p' => $p])
                        @if ($canEdit && ! $audit->isFinished())
                            <form method="post" action="{{ route('audits.points.destroy', [$audit, $p->id]) }}">
                                @csrf
                                <button type="submit" class="link">remover<span class="sr-only"> a marcação {{ $loop->iteration }}</span></button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($canEdit && ! $audit->isFinished())
        <a href="{{ route('audits.finish.confirm', $audit) }}" class="button pill ghost wide">Concluir auditoria</a>
    @endif

    @if ($audit->isFinished())
        <section class="form-card stack done-card">
            <p>Auditoria concluída em {{ $audit->finished_at->format('d/m/Y H:i') }}.</p>
            <a class="button primary pill" href="{{ route('audits.report', $audit) }}">Ver relatório e pedidos à prefeitura <span aria-hidden="true">→</span></a>
            @if ($audit->isPublished())
                <p class="tag">publicada</p>
            @elseif ($canEdit)
                <form action="{{ route('audits.publish', $audit) }}" method="post" class="stack">
                    @csrf
                    <p class="muted">Ao publicar, as marcações desta auditoria ficam disponíveis para sistemas da prefeitura
                        no padrão Open311, sem as observações e com a localização arredondada em uns 100 metros.</p>
                    <button type="submit" class="button pill ghost">Publicar auditoria</button>
                </form>
            @endif
            @unless ($audit->is_demo)
                <a class="button pill ghost" href="{{ route('audits.create', ['previous' => $audit->id]) }}">Refazer esta auditoria</a>
            @endunless
        </section>
    @endif
@endsection
@push('scripts')
    <script src="{{ asset('js/copy.js') }}" defer></script>
    <script src="{{ asset('js/locate.js') }}" defer></script>
    <script src="{{ asset('js/mark-steps.js') }}" defer></script>
@endpush

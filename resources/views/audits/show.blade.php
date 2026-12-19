@extends('layouts.app')
@section('title', $audit->area_name)
@section('content')
    <h1>{{ $audit->area_name }}</h1>
    <p class="muted">{{ $audit->walked_at->format('d/m/Y H:i') }} ·
        {{ $audit->isRoute() ? 'no meu trajeto' : 'em grupo · '.$audit->participants.' pessoas' }}</p>

    @if ($canEdit && $editLink)
        <section class="card">
            <h2>Link de edição</h2>
            <p>Mande este link só para quem está caminhando com você. Quem abrir consegue marcar e apagar pontos.
                Guarde: sem ele não dá para mexer na auditoria em outro celular.</p>
            <input type="text" readonly value="{{ $editLink }}" aria-label="Link de edição" onfocus="this.select()">
        </section>
    @endif

    @if (! $canEdit && ! $audit->isFinished())
        <section class="card">
            <p>Esta auditoria está em andamento. Os pontos aparecem quando a caminhada for concluída.</p>
        </section>
    @endif

    @if ($canEdit && ! $audit->isFinished())
        @if ($audit->isRoute())
            <p class="notice">Não pare nem desvie do caminho por causa do app. Marque rápido e complete a observação
                depois, num lugar seguro.</p>
        @endif

        <section class="card">
            <h2>Marcar um problema</h2>
            @if (session('saved'))<p class="notice" role="status">Ponto salvo.</p>@endif
            @error('limit')<p class="error" role="alert">{{ $message }}</p>@enderror

            <form action="{{ route('audits.points.store', $audit) }}" method="post" class="stack">
                @csrf
                <x-honeypot/>
                @if ($errors->any() && ! $errors->has('limit'))
                    <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta corrigir um campo.' : 'Falta corrigir '.$errors->count().' campos.' }} Veja as mensagens abaixo.</p>
                @endif
                <fieldset>
                    <legend>Categoria</legend>
                    @foreach ($checklist->categories() as $id => $c)
                        <label class="choice">
                            <input type="radio" name="category" value="{{ $id }}" required @checked(old('category') === $id)>
                            <span><strong>{{ $c['name'] }}</strong><small>{{ $c['question'] }}</small></span>
                        </label>
                    @endforeach
                    @error('category')<small class="error">{{ $message }}</small>@enderror
                </fieldset>

                <fieldset>
                    <legend>Gravidade</legend>
                    <div class="severity">
                        @foreach ([1 => 'incomoda', 2 => 'preocupa', 3 => 'evito passar'] as $value => $label)
                            <label><input type="radio" name="severity" value="{{ $value }}"
                                          @checked((int) old('severity', 2) === $value)> {{ $value }} · {{ $label }}</label>
                        @endforeach
                    </div>
                    @error('severity')<small class="error">{{ $message }}</small>@enderror
                </fieldset>

                <fieldset>
                    <legend>Onde</legend>
                    <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                    <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                    <button type="button" class="button" id="locate" hidden>Usar minha localização</button>
                    <small id="location-status" class="muted" aria-live="polite"></small>
                    @error('latitude')<small class="error">{{ $message }}</small>@enderror
                    <label>Referência
                        <input type="text" name="reference" id="reference" maxlength="200" value="{{ old('reference') }}"
                               placeholder="Em frente ao nº 120, esquina com a Rua Flor">
                    </label>
                    @error('reference')<small class="error">{{ $message }}</small>@enderror
                </fieldset>

                <label>Observação (opcional)
                    <textarea name="note" id="note" maxlength="500" rows="3"
                              placeholder="Dois postes apagados seguidos, trecho de uns 50 metros">{{ old('note') }}</textarea>
                    <small class="muted">Descreva o lugar, não as pessoas. Nada de nomes, telefones ou placas.</small>
                    @error('note')<small class="error">{{ $message }}</small>@enderror
                </label>

                <button type="submit" class="button primary">Salvar ponto</button>
            </form>
        </section>
    @endif

    @if ($canEdit || $audit->isFinished())
        <section id="points">
            <h2>{{ $audit->points->count() }} {{ $audit->points->count() === 1 ? 'ponto marcado' : 'pontos marcados' }}</h2>
            <ol class="points">
                @foreach ($audit->points as $p)
                    <li>
                        @include('audits._point', ['p' => $p])
                        @if ($canEdit && ! $audit->isFinished())
                            <form method="post" action="{{ route('audits.points.destroy', [$audit, $p->id]) }}">
                                @csrf
                                <button type="submit" class="link">remover<span class="sr-only"> o ponto {{ $loop->iteration }}</span></button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($canEdit && ! $audit->isFinished())
        <a href="{{ route('audits.finish.confirm', $audit) }}" class="button">Concluir auditoria</a>
    @endif

    @if ($audit->isFinished())
        <section class="card stack">
            <p>Auditoria concluída em {{ $audit->finished_at->format('d/m/Y H:i') }}.</p>
            <a class="button primary" href="{{ route('audits.report', $audit) }}">Ver relatório e pedidos à prefeitura</a>
            @if ($audit->isPublished())
                <p class="tag">publicada</p>
            @elseif ($canEdit)
                <form action="{{ route('audits.publish', $audit) }}" method="post" class="stack">
                    @csrf
                    <p class="muted">Publicar deixa os pontos desta auditoria disponíveis para sistemas da prefeitura
                        (padrão Open311), com a localização arredondada em cerca de 100 metros e sem as observações.</p>
                    <button type="submit" class="button">Publicar auditoria</button>
                </form>
            @endif
            @unless ($audit->is_demo)
                <a class="button" href="{{ route('audits.create', ['previous' => $audit->id]) }}">Refazer esta auditoria</a>
            @endunless
        </section>
    @endif
@endsection
@push('scripts')
    <script src="{{ asset('js/locate.js') }}" defer></script>
@endpush

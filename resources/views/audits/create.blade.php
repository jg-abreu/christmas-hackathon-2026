@extends('layouts.app')
@section('title', $previous ? 'Refazer auditoria' : 'Nova auditoria')
@section('main-class', 'form-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">{{ $previous ? 'Mesma área, outro dia' : 'Nova auditoria' }}</p>
        <h1 class="display">
            <span class="line">{{ $previous ? 'Refazer auditoria' : 'Onde e quando' }}</span>
            <span class="line accent">{{ $previous ? 'da mesma área' : 'você vai caminhar?' }}</span>
        </h1>
    </header>
    @if ($previous)
        <p class="notice">Esta auditoria será comparada com a de
            <strong>{{ $previous->walked_at->format('d/m/Y') }}</strong>.</p>
    @endif

    @unless ($previous)
        <section class="card how-it-works" aria-labelledby="how-title">
            <h2 id="how-title">Como funciona</h2>
            <ol>
                <li><strong>Agora:</strong> escreva a rua e os números do trecho que você vai percorrer, o bairro, o dia e a hora da caminhada.</li>
                <li><strong>Na rua:</strong> em cada lugar que der medo, como um poste apagado, toque em "Marcar um problema". Se estiver tudo bem, siga andando.</li>
                <li><strong>No fim:</strong> responda a algumas perguntas e toque em "Concluir e mandar". O projeto leva os pedidos à prefeitura no relatório da semana.</li>
            </ol>
        </section>
        <p class="notice resume" data-resume-slot hidden>Você tem uma auditoria em andamento neste celular:
            <strong data-resume-area></strong>. <a href="{{ route('home') }}">Continuar a auditoria <span aria-hidden="true">→</span></a></p>
    @endunless

    <form action="{{ route('audits.store') }}" method="post" class="stack form-card">
        @csrf
        <x-honeypot/>
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta corrigir um campo.' : 'Falta corrigir '.$errors->count().' campos.' }} Veja as mensagens abaixo.</p>
        @endif
        <input type="hidden" name="previous_id" value="{{ old('previous_id', $previous?->id) }}">

        <fieldset class="choices">
            <legend>Como vai ser a caminhada?</legend>
            <label class="choice">
                <input type="radio" name="walk_type" value="group" @checked(old('walk_type', ($ownsPrevious ? $previous?->walk_type : null) ?? 'group') === 'group')>
                <span><strong>Em grupo</strong>
                    <small>O método sugere de 3 a 6 pessoas.</small></span>
            </label>
            <label class="choice">
                <input type="radio" name="walk_type" value="route" @checked(old('walk_type', $ownsPrevious ? $previous?->walk_type : null) === 'route')>
                <span><strong>No meu trajeto</strong>
                    <small>O caminho que você já faz.</small></span>
            </label>
            @error('walk_type')<small class="error">{{ $message }}</small>@enderror
        </fieldset>

        <div class="street-field" data-streets-url="{{ route('streets.index') }}">
            <label>Endereço do trecho
                <small class="hint">A rua e os números das casas onde a caminhada começa e termina.</small>
                <input type="text" name="area_name" id="area_name" maxlength="120" required
                       value="{{ old('area_name', $previous?->area_name) }}"
                       placeholder="Rua Bela, do nº 100 ao 300">
                @error('area_name')<small class="error">{{ $message }}</small>@enderror
            </label>
        </div>
        <label>Bairro
            <input type="text" name="neighborhood" id="neighborhood" maxlength="80" required list="neighborhood-list" autocomplete="off"
                   value="{{ old('neighborhood', $previous?->neighborhood) }}" placeholder="Tijuca">
            <small class="hint">Preenchido sozinho quando você escolhe a rua na lista. É por bairro que as auditorias aparecem no painel e no relatório da semana.</small>
            @error('neighborhood')<small class="error">{{ $message }}</small>@enderror
        </label>
        <datalist id="neighborhood-list">
            @foreach ($neighborhoods as $n)<option value="{{ $n }}">@endforeach
        </datalist>
        @unless ($previous)
            <div class="earlier-audits" data-earlier-url="{{ route('audits.earlier') }}" aria-live="polite"></div>
        @endunless

        <label>Dia e hora da caminhada
            <input type="datetime-local" name="walked_at" required value="{{ old('walked_at', now()->format('Y-m-d\TH:i')) }}"
                   min="{{ now()->subDays(30)->startOfDay()->format('Y-m-d\TH:i') }}"
                   max="{{ now()->addDays(\App\Http\Requests\StoreAuditRequest::DAYS_AHEAD)->endOfDay()->format('Y-m-d\TH:i') }}">
            @error('walked_at')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label class="participants-field">Quantas pessoas vão caminhar
            <input type="number" name="participants" min="1" max="50" value="{{ old('participants', $previous && ! $previous->isRoute() ? $previous->participants : 3) }}">
            @error('participants')<small class="error">{{ $message }}</small>@enderror
        </label>

        <button type="submit" class="button primary pill">Começar <span aria-hidden="true">→</span></button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/streets.js') }}" defer></script>
    <script src="{{ asset('js/earlier-audits.js') }}" defer></script>
@endpush

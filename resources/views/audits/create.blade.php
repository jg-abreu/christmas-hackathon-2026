@extends('layouts.app')
@section('title', $previous ? 'Refazer auditoria' : 'Nova auditoria')
@section('main-class', 'form-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">{{ $previous ? 'Mesma área, outro dia' : 'Passo 1 de 3' }}</p>
        <h1 class="display">
            <span class="line">{{ $previous ? 'Refazer auditoria' : 'Nova auditoria' }}</span>
            <span class="line accent">{{ $previous ? 'da mesma área' : 'antes de sair' }}</span>
        </h1>
        <p class="lead">Leva menos de um minuto. Depois é só caminhar e marcar o que encontrar.</p>
    </header>
    @if ($previous)
        <p class="notice">Esta auditoria será comparada com a de
            <strong>{{ $previous->walked_at->format('d/m/Y') }}</strong>.</p>
    @endif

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
                <input type="radio" name="walk_type" value="group" @checked(old('walk_type', 'group') === 'group')>
                <span><strong>Em grupo</strong>
                    <small>Uma caminhada combinada, de 3 a 6 pessoas, seguindo a lista com calma.</small></span>
            </label>
            <label class="choice">
                <input type="radio" name="walk_type" value="route" @checked(old('walk_type') === 'route')>
                <span><strong>No meu trajeto</strong>
                    <small>O caminho que você já faz no dia a dia, como a volta do trabalho ou da faculdade.</small></span>
            </label>
            @error('walk_type')<small class="error">{{ $message }}</small>@enderror
        </fieldset>

        <div class="street-field" data-streets-url="{{ route('streets.index') }}">
            <label>Área <small class="hint">Comece pelo nome da rua. Depois diga o trecho, se quiser.</small>
                <input type="text" name="area_name" id="area_name" maxlength="120" required
                       value="{{ old('area_name', $previous?->area_name) }}"
                       placeholder="Rua Bela, da estação até a escola">
                @error('area_name')<small class="error">{{ $message }}</small>@enderror
            </label>
        </div>
        @unless ($previous)
            <div class="earlier-audits" data-earlier-url="{{ route('audits.earlier') }}" aria-live="polite"></div>
        @endunless

        <label>Data e hora da caminhada <small class="hint">Já vem com agora. Ajuste se for caminhar mais tarde.</small>
            <input type="datetime-local" name="walked_at" required value="{{ old('walked_at', now()->format('Y-m-d\TH:i')) }}"
                   min="{{ now()->subDays(30)->startOfDay()->format('Y-m-d\TH:i') }}"
                   max="{{ now()->addDay()->endOfDay()->format('Y-m-d\TH:i') }}">
            @error('walked_at')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label class="participants-field">Quantas pessoas vão caminhar
            <input type="number" name="participants" min="1" max="50" value="{{ old('participants', 3) }}">
            @error('participants')<small class="error">{{ $message }}</small>@enderror
        </label>

        <p class="safety-note">Não pedimos nomes. No trajeto do dia a dia, não pare nem desvie do caminho por causa do aplicativo:
            marque rápido e pule a observação, que é opcional, se não estiver num lugar seguro.</p>

        <button type="submit" class="button primary pill">Começar <span aria-hidden="true">→</span></button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/streets.js') }}" defer></script>
    <script src="{{ asset('js/earlier-audits.js') }}" defer></script>
@endpush

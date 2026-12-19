@extends('layouts.app')
@section('title', $previous ? 'Refazer auditoria' : 'Nova auditoria')
@section('content')
    <h1>{{ $previous ? 'Refazer auditoria' : 'Nova auditoria' }}</h1>
    @if ($previous)
        <p class="notice">Esta auditoria será comparada com a de
            <strong>{{ $previous->walked_at->format('d/m/Y') }}</strong>.</p>
    @endif

    <form action="{{ route('audits.store') }}" method="post" class="stack">
        @csrf
        <x-honeypot/>
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta corrigir um campo.' : 'Falta corrigir '.$errors->count().' campos.' }} Veja as mensagens abaixo.</p>
        @endif
        <input type="hidden" name="previous_id" value="{{ old('previous_id', $previous?->id) }}">

        <fieldset>
            <legend>Como vai ser a caminhada?</legend>
            <label class="choice">
                <input type="radio" name="walk_type" value="group" @checked(old('walk_type', 'group') === 'group')>
                <span><strong>Em grupo</strong>
                    <small>Uma caminhada combinada, de 3 a 6 pessoas, seguindo o checklist com calma.</small></span>
            </label>
            <label class="choice">
                <input type="radio" name="walk_type" value="route" @checked(old('walk_type') === 'route')>
                <span><strong>No meu trajeto</strong>
                    <small>O caminho que você já faz no dia a dia, como a volta do trabalho ou da faculdade.</small></span>
            </label>
            @error('walk_type')<small class="error">{{ $message }}</small>@enderror
        </fieldset>

        <label>Área
            <input type="text" name="area_name" maxlength="120" required
                   value="{{ old('area_name', $previous?->area_name) }}"
                   placeholder="Rua Bela, da estação até a escola">
            @error('area_name')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label>Data e hora da caminhada
            <input type="datetime-local" name="walked_at" required value="{{ old('walked_at') }}"
                   min="{{ now()->subDays(30)->startOfDay()->format('Y-m-d\TH:i') }}"
                   max="{{ now()->addDay()->endOfDay()->format('Y-m-d\TH:i') }}">
            @error('walked_at')<small class="error">{{ $message }}</small>@enderror
        </label>

        <label>Quantas pessoas vão caminhar (no trajeto, conta só você)
            <input type="number" name="participants" min="1" max="50" required value="{{ old('participants', 3) }}">
            @error('participants')<small class="error">{{ $message }}</small>@enderror
        </label>

        <p class="muted">Não pedimos nomes. No trajeto do dia a dia, não pare nem desvie do caminho por causa do app:
            marque rápido e complete a observação depois, num lugar seguro.</p>

        <button type="submit" class="button primary">Começar</button>
    </form>
@endsection

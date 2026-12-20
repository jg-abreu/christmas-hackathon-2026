@extends('layouts.app')
@section('title', 'Concluir auditoria')
@section('main-class', 'form-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">Passo 3 de 3 · última etapa</p>
        <h1 class="display"><span class="line">Antes de concluir,</span><span class="line accent">como foi a rua?</span></h1>
        <p class="lead">Uma pergunta para cada item da lista, mesmo os que não tiveram marcação. Responda pelo que o grupo sentiu no caminho.</p>
    </header>
    <div class="form-card stack">
        <form action="{{ route('audits.finish', $audit) }}" method="post" class="stack mark-form">
            @csrf
            @if ($errors->any())
                <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta uma resposta.' : 'Faltam '.$errors->count().' respostas.' }} Veja abaixo.</p>
            @endif
            @foreach ($checklist->ratings() as $id => $rating)
                <div class="mark-step" data-step="{{ $checklist->category($id)['name'] }}">
                    <fieldset class="choices">
                        <legend><span class="rating-item">@include('partials.category-icon', ['key' => $id]) {{ $checklist->category($id)['name'] }}</span>
                            {{ $rating['question'] }}</legend>
                        <div class="severity segmented rating">
                            @foreach ($rating['answers'] as $value => $label)
                                <label class="seg sev-{{ $value }}"><input type="radio" name="ratings[{{ $id }}]" value="{{ $value }}"
                                    @checked((int) old("ratings.$id") === $value)> <span class="dot dot-{{ $value }}" aria-hidden="true"></span>{{ $label }}</label>
                            @endforeach
                        </div>
                        @error("ratings.$id")<small class="error">{{ $message }}</small>@enderror
                    </fieldset>
                </div>
            @endforeach

            <div class="mark-step" data-step="Concluir">
                <p><strong>{{ $audit->area_name }}</strong> tem
                    <strong>{{ $audit->points_count }} {{ $audit->points_count === 1 ? 'marcação' : 'marcações' }}</strong>.</p>
                <p>Depois de concluir, não dá mais para fazer nem apagar marcações. O relatório sai na hora, com a nota e os
                    pedidos à prefeitura, e quem tiver o link da auditoria passa a ver as marcações.</p>
                <button type="submit" class="button primary pill wide">Concluir auditoria <span aria-hidden="true">→</span></button>
            </div>
        </form>
        <a href="{{ route('audits.show', $audit) }}" class="button pill ghost">Voltar e continuar marcando</a>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/mark-steps.js') }}" defer></script>
@endpush

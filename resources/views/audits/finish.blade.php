@extends('layouts.app')
@section('title', 'Concluir auditoria')
@section('main-class', 'form-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">Última etapa</p>
        @if ($unmarked)
            <h1 class="display"><span class="line">Antes de concluir,</span><span class="line accent">o que ninguém marcou</span></h1>
            <p class="lead">{{ count($unmarked) === 1 ? 'Falta 1 item' : 'Faltam '.count($unmarked).' itens' }} sem marcação.
                Diga como {{ count($unmarked) === 1 ? 'ele estava' : 'eles estavam' }}. Os itens que você marcou já estão avaliados.</p>
        @else
            <h1 class="display"><span class="line">Tudo pronto</span><span class="line accent">para concluir</span></h1>
            <p class="lead">Todos os itens têm marcação, então não há nada a perguntar.</p>
        @endif
    </header>
    <div class="form-card stack">
        <form action="{{ route('audits.finish', $audit) }}" method="post" class="stack mark-form" data-auto-advance>
            @csrf
            @if ($errors->any())
                <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta uma resposta.' : 'Faltam '.$errors->count().' respostas.' }} Veja abaixo.</p>
            @endif
            @foreach ($unmarked as $id => $rating)
                <div class="mark-step" role="group" aria-label="{{ $checklist->category($id)['name'] }}" data-step="{{ $checklist->category($id)['name'] }}">
                    <fieldset class="choices">
                        <legend><span class="rating-item">@include('partials.category-icon', ['key' => $id]) {{ $checklist->category($id)['name'] }}</span>
                            {{ $rating['question'] }}</legend>
                        <div class="severity segmented rating">
                            @foreach ($rating['answers'] as $value => $label)
                                <label class="seg sev-{{ $value }}"><input type="radio" name="ratings[{{ $id }}]" value="{{ $value }}"
                                    @checked((int) old("ratings.$id") === $value)> <span class="dot dot-{{ $value }}" aria-hidden="true"></span>{{ $label }}</label>
                            @endforeach
                            <label class="seg sev-0"><input type="radio" name="ratings[{{ $id }}]" value="0"
                                @checked(old("ratings.$id") === '0')> <span class="dot dot-0" aria-hidden="true"></span>Não sei dizer</label>
                        </div>
                        @error("ratings.$id")<small class="error">{{ $message }}</small>@enderror
                    </fieldset>
                </div>
            @endforeach

            <div class="mark-step" data-step="Concluir" data-label="Tudo pronto">
                <p><strong>{{ $audit->area_name }}</strong> tem
                    <strong>{{ $audit->points_count }} {{ $audit->points_count === 1 ? 'marcação' : 'marcações' }}</strong>.</p>
                <p>Ao concluir, as marcações não mudam mais{{ $audit->isRoute() ? '' : ' para ninguém do grupo' }}, e a auditoria vai para o painel do bairro e para o relatório de segunda-feira à prefeitura.
                    O lugar aparece de forma aproximada e só com o dia. Dá para tirar do ar depois.</p>
                @include('partials.report-trial')
                <button type="submit" class="button primary pill wide">Concluir e mandar <span aria-hidden="true">→</span></button>
            </div>
        </form>
        <a href="{{ route('audits.show', $audit) }}" class="button pill ghost">Voltar e continuar marcando</a>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/mark-steps.js') }}" defer></script>
@endpush

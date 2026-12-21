@extends('layouts.app')
@section('title', $audit->area_name)
@section('main-class', 'form-page audit-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">{{ $audit->isFinished() ? 'Auditoria concluída' : 'Passo 2 de 3 · em andamento' }}</p>
        <h1 class="display"><span class="line">{{ $audit->area_name }}</span></h1>
        <p class="meta-row">
            {{-- Someone walking their own route alone: the hour would show their routine to strangers. --}}
            <span>{{ $audit->walked_at->format($audit->isRoute() && ! $canEdit ? 'd/m/Y' : 'd/m/Y H:i') }}</span>
            <span>{{ $audit->isRoute() ? 'no meu trajeto' : 'em grupo · '.$audit->participants.' pessoas' }}</span>
        </p>
    </header>

    @if ($canEdit)
        <span hidden data-resume-url="{{ route('audits.show', $audit) }}" data-resume-area="{{ $audit->area_name }}"
              data-resume-done="{{ $audit->isFinished() ? '1' : '0' }}"></span>
    @endif

    @if ($canEdit && $editLink)
        <details class="card edit-link">
            <summary><strong>{{ $audit->isFinished() ? 'Link de edição' : ($audit->isRoute() ? 'Link para voltar aqui depois' : 'Convidar o grupo para marcar junto') }}</strong></summary>
            <p class="muted">{{ $audit->isFinished() ? 'Serve para publicar e refazer a auditoria. Não compartilhe: para mostrar a outras pessoas, use o link para compartilhar, mais abaixo.'
                : ($audit->isRoute() ? 'É com ele que você volta aqui e refaz o trajeto. Não compartilhe.'
                : 'Mande só para quem caminha com você. Serve também para refazer a caminhada.') }}</p>
            <input type="text" id="edit-link" readonly value="{{ $editLink }}" aria-label="Link de edição" onfocus="this.select()">
            @unless ($audit->isFinished())<small class="hint">Use este link, não o endereço que aparece no navegador: só ele deixa marcar.</small>@endunless
            <p class="share-actions">
                <button type="button" class="button pill copy" data-target="edit-link" hidden>Copiar link de edição</button>
                @unless ($audit->isRoute() || $audit->isFinished())
                    <button type="button" class="button pill ghost" data-share="edit-link" data-title="Auditoria noturna: {{ $audit->area_name }}" hidden>Mandar para o grupo</button>
                @endunless
            </p>
        </details>
    @endif

    @if (session('closed'))
        <p class="notice" role="status">Esta auditoria já foi concluída{{ session('lost') ? ' por outra pessoa do grupo' : '' }}, então não recebe mais marcações.</p>
        @if ($lost = session('lost'))
            <section class="card lost-mark">
                <h2>A sua marcação não foi salva</h2>
                <p class="muted">Copie o que você escreveu e mande para quem concluiu, para entrar no pedido à prefeitura.</p>
                <textarea id="lost-mark" readonly rows="4" aria-label="O que você escreveu">{{ $checklist->category($lost['category'])['name'] ?? '' }} ({{ \App\Models\Point::SEVERITY_LABELS[$lost['severity'] ?? 2] ?? '' }}){{ ! empty($lost['reference']) ? ': '.$lost['reference'] : '' }}{{ ! empty($lost['note']) ? '. '.$lost['note'] : '' }}</textarea>
                <button type="button" class="button pill ghost copy" data-target="lost-mark" hidden>Copiar o que escrevi</button>
            </section>
        @endif
    @endif

    @if (! $canEdit && ! $audit->isFinished())
        <section class="card">
            <p>A caminhada ainda não terminou. As marcações aparecem aqui quando o grupo concluir a auditoria.</p>
        </section>
    @endif

    @if ($canEdit && ! $audit->isFinished())
        @if ($audit->isRoute())
            <p class="notice">Não pare nem desvie do caminho por causa do aplicativo.</p>
        @endif

        <section class="card how-it-works now-what" aria-labelledby="now-title">
            <h2 id="now-title">O que fazer agora</h2>
            <p>Caminhe pela área. Viu algo que dá medo ou atrapalha? Marque abaixo, no lugar onde está. Não viu nada? Siga andando.
                Não precisa marcar nada.</p>
            <p>Quando terminar o caminho, toque em <strong>Concluir auditoria</strong>, no fim da página.@unless ($audit->isRoute())
                Só uma pessoa do grupo conclui: combinem quem, porque depois disso ninguém mais marca.@endunless</p>
        </section>

        <section class="form-card mark-card" id="mark">
            <h2>Marcar um problema</h2>
            @if (session('saved'))<p class="notice" role="status">Marcação salva ({{ $audit->points->count() }} no total). Siga andando e marque o próximo problema. Terminou o caminho? Toque em Concluir auditoria, no fim da página.</p>@endif
            @error('limit')<p class="error" role="alert">{{ $message }}</p>@enderror

            <form action="{{ route('audits.points.store', $audit) }}" method="post" class="stack mark-form" @if (session('saved')) data-fresh @endif>
                @csrf
                <x-honeypot/>
                @if ($errors->any() && ! $errors->has('limit'))
                    <p class="error" role="alert">{{ $errors->count() === 1 ? 'Falta corrigir um campo.' : 'Falta corrigir '.$errors->count().' campos.' }} Veja as mensagens abaixo.</p>
                @endif
                <div class="mark-step" role="group" aria-label="Categoria" data-step="Categoria">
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

                <div class="mark-step" role="group" aria-label="Gravidade" data-step="Gravidade">
                <fieldset class="choices">
                    <legend>Qual a gravidade?</legend>
                    <div class="severity segmented">
                        @foreach (\App\Models\Point::SEVERITY_LABELS as $value => $label)
                            <label class="seg sev-{{ $value }}"><input type="radio" name="severity" value="{{ $value }}"
                                          @checked((int) old('severity', 2) === $value)> <span class="dot dot-{{ $value }}" aria-hidden="true"></span>{{ $label }}</label>
                        @endforeach
                    </div>
                    @error('severity')<small class="error">{{ $message }}</small>@enderror
                </fieldset>
                </div>

                <div class="mark-step" role="group" aria-label="Onde" data-step="Onde" data-needs-place>
                <fieldset class="choices">
                    <legend>Onde fica?</legend>
                    <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                    <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                    <button type="button" class="button pill ghost" id="locate" hidden>Usar minha localização</button>
                    <small id="location-status" class="muted" aria-live="polite"></small>
                    @error('latitude')<small class="error">{{ $message }}</small>@enderror
                    <label>Referência <small class="hint">Mesmo com a localização, ajuda escrever o número ou a esquina.</small>
                        <input type="text" name="reference" id="reference" maxlength="200" value="{{ old('reference') }}"
                               placeholder="Em frente ao nº 120, esquina com a Rua Flor">
                    </label>
                    @error('reference')<small class="error">{{ $message }}</small>@enderror
                </fieldset>
                </div>

                <div class="mark-step" role="group" aria-label="Observação" data-step="Observação">
                <label>Quer descrever? <small class="hint">Opcional. Sem nomes, telefones ou placas.</small>
                    <textarea name="note" id="note" maxlength="500" rows="3"
                              placeholder="Dois postes apagados seguidos, trecho de uns 50 metros">{{ old('note') }}</textarea>
                    @error('note')<small class="error">{{ $message }}</small>@enderror
                </label>

                <button type="submit" class="button primary pill wide">Salvar marcação</button>
                </div>
            </form>
        </section>
    @endif

    @if (session('removed'))<p class="notice" role="status">Marcação removida.</p>@endif

    @if (($canEdit || $audit->isFinished()) && $audit->points->isNotEmpty())
        <section id="points" class="points-section">
            <div class="points-head">
                <h2>{{ $audit->points->count() }} {{ $audit->points->count() === 1 ? 'marcação' : 'marcações' }}</h2>
                @if ($canEdit && ! $audit->isFinished() && ! $audit->isRoute())
                    <a class="nav" data-reload href="{{ route('audits.show', ['audit' => $audit, 'em' => now()->format('His')]) }}#points">Atualizar a lista<span class="sr-only"> com as marcações do grupo</span></a>
                @endif
            </div>
            <ol class="points point-cards">
                @foreach ($audit->points as $p)
                    <li class="sev-{{ $p->severity }}">
                        @include('audits._point', ['p' => $p, 'coordinates' => false])
                        @if ($canEdit && ! $audit->isFinished())
                            <form method="post" action="{{ route('audits.points.destroy', [$audit, $p->id]) }}">
                                @csrf
                                <button type="submit" class="link" data-confirm="Confirmar: remover">remover<span class="sr-only"> a marcação {{ $loop->iteration }}</span></button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($canEdit && ! $audit->isFinished())
        <div class="finish-cta stack">
            <p class="muted">Terminou o caminho? Conclua para ver o relatório e os pedidos à prefeitura.</p>
            <a href="{{ route('audits.finish.confirm', $audit) }}" class="button primary pill wide" data-finish>Concluir auditoria <span aria-hidden="true">→</span></a>
        </div>
        @include('partials.emergency')
    @endif

    @if ($audit->isFinished())
        <section class="form-card stack done-card" id="done">
            @if (session('published'))<p class="notice" role="status">Pronto, a auditoria vai no relatório da semana.@if ($audit->neighborhood) Ela já aparece no <a href="{{ route('panel.show', \App\Support\Neighborhood::key($audit->neighborhood)) }}">painel do bairro</a>.@endif</p>@endif
            @if (session('unpublished'))<p class="notice" role="status">A auditoria saiu do painel e dos próximos relatórios. O link de leitura continua funcionando para quem já tem.</p>@endif
            <p>Auditoria concluída em {{ $audit->finished_at->format($audit->isRoute() && ! $canEdit ? 'd/m/Y' : 'd/m/Y H:i') }}.</p>
            <a class="button primary pill" href="{{ route('audits.report', $audit) }}">Ver relatório e pedidos à prefeitura <span aria-hidden="true">→</span></a>
            @if ($canEdit)
                <div class="share-link stack">
                    <label for="share-link"><strong>Link para compartilhar</strong>
                        <small class="hint">Só leitura. Pode mandar no grupo do bairro ou para a prefeitura. Quem abre vê o local de cada marcação arredondado (uns 100 metros).</small></label>
                    <input type="text" id="share-link" readonly value="{{ route('audits.report', $audit) }}" onfocus="this.select()">
                    <p class="share-actions">
                        <button type="button" class="button pill ghost copy" data-target="share-link" hidden>Copiar link para compartilhar</button>
                        <button type="button" class="button pill ghost" data-share="share-link" data-title="Auditoria noturna: {{ $audit->area_name }}" hidden>Compartilhar</button>
                    </p>
                </div>
            @endif
            @if ($audit->isPublished())
                <p><span class="tag">no relatório da semana</span></p>
                <p class="muted">Está no painel do bairro e vai no próximo relatório que o projeto manda à prefeitura, na segunda-feira.</p>
                @if ($canEdit)
                    <form action="{{ route('audits.unpublish', $audit) }}" method="post">
                        @csrf
                        <button type="submit" class="link" data-confirm="Confirmar: tirar do relatório">Tirar do painel e dos próximos relatórios</button>
                    </form>
                @endif
            @elseif ($canEdit)
                <form action="{{ route('audits.publish', $audit) }}" method="post" class="stack">
                    @csrf
                    <h2>Mandar para a prefeitura</h2>
                    <p>Toque no botão abaixo e pronto. Toda segunda-feira o projeto junta as auditorias da semana num relatório,
                        separado por órgão e por bairro, e manda por e-mail para a prefeitura.</p>
                    @include('partials.report-trial')
                    <p class="muted">A auditoria entra no <a href="{{ route('panel.index') }}">painel por bairro</a>, com o local arredondado e sem horário,
                        e aparece para quem for auditar a mesma rua. As observações vão no relatório; nomes e contatos já são recusados.
                        Dá para desfazer depois.</p>
                    <button type="submit" class="button primary pill" data-confirm="Confirmar: mandar para o relatório">Mandar para o relatório da semana</button>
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

@extends('layouts.app')
@section('title', $audit->area_name)
@section('main-class', 'form-page audit-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">{{ $audit->isFinished() ? 'Auditoria concluída' : 'Em andamento' }}</p>
        <h1 class="display"><span class="line">{{ $audit->area_name }}</span></h1>
        <p class="meta-row">
            {{-- Strangers see only the day: the hour would show a routine. --}}
            @if ($audit->neighborhood)<span>{{ $audit->neighborhood }}</span>@endif
            <span>{{ $audit->walked_at->format(! $canEdit ? 'd/m/Y' : 'd/m/Y H:i') }}</span>
            @if (! $audit->isRoute())<span>{{ 'em grupo · '.$audit->participants.' pessoas' }}</span>@elseif ($canEdit)<span>no meu trajeto</span>@endif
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
        <section class="card how-it-works now-what" aria-labelledby="now-title">
            <h2 id="now-title">O que fazer agora</h2>
            <p>Viu algo que dá medo? Marque abaixo, no lugar onde está. Não viu nada? Siga andando.
                No fim do caminho, toque em <strong>Concluir auditoria</strong>.@unless ($audit->isRoute()) Só uma pessoa do grupo conclui.@endunless</p>
        </section>

        <section class="form-card mark-card" id="mark">
            <h2>Marcar um problema</h2>
            @if (session('saved'))<p class="notice" role="status">Marcação salva ({{ $audit->points->count() }} no total). Siga andando.</p>@endif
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
                            <span><strong>{{ $c['problem'] ?? $c['name'] }}</strong><small class="sr-only">{{ $c['name'] }}: {{ $c['question'] }}</small></span>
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
                                          @checked(old('severity') !== null && (int) old('severity') === $value)> <span class="dot dot-{{ $value }}" aria-hidden="true"></span>{{ $label }}</label>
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
                    {{-- Two ways to say where: the phone's location or a written reference. Either one is enough. --}}
                    <div class="place-option place-gps">
                        <button type="button" class="button pill ghost wide" id="locate" hidden>
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                            Usar minha localização</button>
                        <small id="location-status" class="muted" aria-live="polite"></small>
                        @error('latitude')<small class="error">{{ $message }}</small>@enderror
                    </div>
                    <div class="or-divider" aria-hidden="true"><span>ou</span></div>
                    <label class="place-option place-ref"><span class="sr-only">Referência</span>
                        <svg class="place-ref-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M14 6l4 4"/></svg>
                        <input type="text" name="reference" id="reference" maxlength="200" value="{{ old('reference') }}"
                               placeholder="Em frente ao nº 120, esquina com a Rua Flor">
                    </label>
                    @error('reference')<small class="error">{{ $message }}</small>@enderror
                </fieldset>
                </div>

                <div class="mark-step" role="group" aria-label="Observação" data-step="Observação">
                <label>Quer descrever? <small class="hint">Opcional. Aparece no relatório público e no e-mail à prefeitura. Descreva o lugar, não as pessoas: sem nomes, telefones, placas ou horários.</small>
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
                    <a class="button pill ghost nav-button" data-reload href="{{ route('audits.show', ['audit' => $audit, 'em' => now()->format('His')]) }}#points">Atualizar a lista<span class="sr-only"> com as marcações do grupo</span></a>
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
            <a href="{{ route('audits.finish.confirm', $audit) }}" class="button primary pill wide" data-finish>Concluir auditoria <span aria-hidden="true">→</span></a>
        </div>
        @include('partials.emergency')
    @endif

    @if ($audit->isFinished())
        <section class="form-card stack done-card" id="done">
            @if (session('published'))<p class="notice" role="status">Pronto, a auditoria foi mandada para o relatório da semana.</p>@endif
            @if (session('unpublished'))<p class="notice" role="status">Pronto, a auditoria saiu do painel e dos próximos relatórios. O link de leitura parou de funcionar para quem não tem o link de edição.</p>@endif
            <p>Auditoria concluída em {{ $audit->finished_at->format(! $canEdit ? 'd/m/Y' : 'd/m/Y H:i') }}.</p>
            <a class="button primary pill" href="{{ route('audits.report', $audit) }}">Ver relatório e pedidos à prefeitura <span aria-hidden="true">→</span></a>
            @if ($canEdit && ! $audit->isWithdrawn())
                <div class="share-link stack">
                    <label for="share-link"><strong>Link para compartilhar</strong></label>
                    <input type="text" id="share-link" readonly value="{{ route('audits.report', $audit) }}" onfocus="this.select()">
                    <p class="share-actions">
                        <button type="button" class="button pill ghost copy" data-target="share-link" hidden>Copiar link para compartilhar</button>
                        <button type="button" class="button pill ghost" data-share="share-link" data-title="Auditoria noturna: {{ $audit->area_name }}" hidden>Compartilhar</button>
                    </p>
                </div>
            @endif
            @include('partials.send-to-report')
            @if ($canEdit && ! $audit->is_demo)
                <a class="button pill ghost" href="{{ route('audits.create', ['previous' => $audit->id]) }}">Refazer esta auditoria</a>
            @endif
        </section>
    @endif
@endsection
@push('scripts')
    <script src="{{ asset('js/copy.js') }}" defer></script>
    <script src="{{ asset('js/locate.js') }}" defer></script>
    <script src="{{ asset('js/mark-steps.js') }}" defer></script>
@endpush

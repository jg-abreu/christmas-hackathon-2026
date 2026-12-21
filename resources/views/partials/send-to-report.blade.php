{{-- The "send to the weekly report" box, on the audit page and on its report. Needs $audit and $canEdit. --}}
@php($sendDay = \App\Reports\WeeklyReport::nextSend()->format('d/m'))
@if ($audit->isPublished())
    <div class="sent-box stack" id="send">
        <p class="sent-status" @if (session('published') || session('finished')) role="status" @endif><strong>✓ Mandada para o relatório da semana.</strong>
            Vai no relatório de segunda-feira, {{ $sendDay }}.@if ($audit->neighborhood) Já está no painel de {{ $audit->neighborhood }}.@endif</p>
        @include('partials.report-trial')
        @if ($audit->neighborhood)
            <p class="share-actions"><a class="button pill ghost" href="{{ route('panel.show', \App\Support\Neighborhood::key($audit->neighborhood)) }}">Ver o painel de {{ $audit->neighborhood }}</a></p>
        @endif
        @if ($canEdit)
            <form action="{{ route('audits.unpublish', $audit) }}" method="post">
                @csrf
                <button type="submit" class="link" data-confirm="Toque de novo para tirar do relatório">Tirar do painel e dos próximos relatórios</button>
            </form>
        @endif
    </div>
@elseif ($canEdit && ! $audit->is_demo)
    <form action="{{ route('audits.publish', $audit) }}" method="post" class="stack send-box" id="send">
        @csrf
        <h2>Mandar para a prefeitura</h2>
        <p>Toque em "Mandar para o relatório da semana" e confirme. Toda segunda-feira o projeto junta as auditorias da semana num relatório,
            separado por órgão e por bairro, e manda por e-mail para a prefeitura. Esta vai na segunda-feira, {{ $sendDay }}.</p>
        @include('partials.report-trial')
        @unless ($audit->neighborhood)
            <label>Bairro
                <input type="text" name="neighborhood" maxlength="80" required autocomplete="off" placeholder="Tijuca">
                <small class="hint">Esta auditoria foi criada antes do campo de bairro. Sem ele, ela não entra no painel nem no relatório.</small>
                @error('neighborhood')<small class="error">{{ $message }}</small>@enderror
            </label>
        @endunless
        <p class="muted">A auditoria entra no painel por bairro e aparece para quem for auditar a mesma rua.
            O lugar aparece de forma aproximada, a cerca de um quarteirão, e só com o dia, sem a hora. As referências e observações que vocês escreveram aparecem como estão.
            Dá para desfazer depois.</p>
        <button type="submit" class="button primary pill" data-confirm="Toque de novo para confirmar o envio">Mandar para o relatório da semana</button>
    </form>
@endif

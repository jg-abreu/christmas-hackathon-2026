<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <script>document.documentElement.classList.add('js')</script>
    <title>@yield('title') · Auditoria Noturna</title>
    <meta name="description" content="@yield('description', 'Caminhe pela rua à noite, marque o que dá medo e receba os pedidos prontos para a prefeitura.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Auditoria Noturna">
    <meta property="og:title" content="@yield('title') · Auditoria Noturna">
    <meta property="og:description" content="@yield('description', 'Caminhe pela rua à noite, marque o que dá medo e receba os pedidos prontos para a prefeitura.')">
    <meta property="og:image" content="{{ asset('icon-512.png') }}">
    <meta property="og:locale" content="pt_BR">
    <meta name="twitter:card" content="summary">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#11131a">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <a href="{{ route('home') }}" class="brand nav"><img src="{{ asset('logo.svg') }}" alt="" width="32" height="32">Auditoria Noturna</a>
    <nav class="site-nav" aria-label="Principal">
        <a class="button pill ghost nav-button" href="{{ route('panel.index') }}" @if (request()->routeIs('panel.*')) aria-current="page" @endif>Painel</a>
        <a class="button pill ghost nav-button" href="{{ route('weekly.index') }}" @if (request()->routeIs('weekly.*')) aria-current="page" @endif>Relatórios</a>
        @if (\App\Support\Demo::enabled())
            <a class="button pill ghost nav-button" href="{{ route('demo') }}" title="Exemplo com dados fictícios">Exemplo</a>
        @endif
    </nav>
</header>
@if (isset($audit) && $audit instanceof \App\Models\Audit && $audit->is_demo)
    <aside class="demo-banner" aria-label="Aviso">Exemplo com dados fictícios. A rua e as marcações foram inventadas
        para mostrar como o aplicativo funciona.</aside>
@endif
<main @hasSection('main-class') class="@yield('main-class')" @endif>
    @yield('content')
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <p class="footer-brand"><img src="{{ asset('logo.svg') }}" alt="" width="28" height="28"> Auditoria Noturna</p>
        <nav class="footer-links" aria-label="Rodapé">
            <a href="{{ route('audits.create') }}">Nova auditoria</a>
            <a href="{{ route('panel.index') }}">Painel por bairro</a>
            <a href="{{ route('weekly.index') }}">Relatórios da semana</a>
            <a href="https://github.com/jg-abreu/christmas-hackathon-2026">Código-fonte</a>
        </nav>
        <p>Baseado na auditoria de segurança das mulheres (METRAC, ONU-Habitat, ONU Mulheres).</p>
        <p>Não registra crimes. Em emergência, ligue <a href="tel:190">190</a>. Violência contra a mulher: <a href="tel:180">180</a>.</p>
        <p>Feito para o Hackathon de Natal 2026 da Papo de Dev RJ.</p>
    </div>
</footer>
<script src="{{ asset('js/forms.js') }}" defer></script>
@stack('scripts')
</body>
</html>

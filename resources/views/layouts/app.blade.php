<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <script>document.documentElement.classList.add('js')</script>
    <title>@yield('title') · Auditoria Noturna</title>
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
</header>
@if (isset($audit) && $audit instanceof \App\Models\Audit && $audit->is_demo)
    <aside class="demo-banner" aria-label="Aviso">Exemplo com dados fictícios: a rua, os números e os pontos foram
        inventados para mostrar como o app funciona.</aside>
@endif
<main @hasSection('main-class') class="@yield('main-class')" @endif>
    @yield('content')
</main>
<footer class="site-footer">
    <div class="footer-grid">
        <p class="footer-brand"><img src="{{ asset('logo.svg') }}" alt="" width="28" height="28"> Auditoria Noturna</p>
        <p>Em grupo ou no seu trajeto, nunca pare nem desvie do caminho por causa do app. O app não guarda nomes, contas
            nem fotos: só os pontos marcados.</p>
        <p>Método adaptado da auditoria de segurança das mulheres (METRAC, ONU-Habitat, ONU Mulheres).
            <a href="https://github.com/jg-abreu/christmas-hackathon-2026">Código-fonte</a></p>
    </div>
</footer>
@stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · Auditoria Noturna</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <a href="{{ route('home') }}" class="brand">Auditoria Noturna</a>
</header>
<main @hasSection('main-class') class="@yield('main-class')" @endif>
    @yield('content')
</main>
<footer class="site-footer">
    <p>Em grupo ou no seu trajeto, nunca pare nem desvie do caminho por causa do app. O app não guarda nomes, contas
        nem fotos: só os pontos marcados.</p>
    <p>Método adaptado da auditoria de segurança das mulheres (METRAC, ONU-Habitat, ONU Mulheres).</p>
</footer>
@stack('scripts')
</body>
</html>

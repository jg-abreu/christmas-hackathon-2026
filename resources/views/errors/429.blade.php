@extends('layouts.app')
@section('title', 'Muitos envios seguidos')
@section('content')
    <h1>Muitos envios seguidos</h1>
    <p>Para evitar abuso, o app limita quantas auditorias e pontos podem ser enviados da mesma conexão em pouco
        tempo. Espere alguns minutos e tente de novo. Nada do que você já salvou foi perdido.</p>
    <p><a class="nav" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

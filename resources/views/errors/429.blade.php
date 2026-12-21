@extends('layouts.app')
@section('title', 'Muitos envios seguidos')
@section('content')
    <h1>Muitos envios seguidos</h1>
    <p>O aplicativo limita quantas auditorias e marcações uma mesma conexão pode enviar em pouco tempo, para evitar abuso.
        Espere alguns minutos e tente de novo. O que você já salvou continua lá.</p>
    <p><a class="button pill ghost nav-button" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

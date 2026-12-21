@extends('layouts.app')
@section('title', 'Algo deu errado')
@section('content')
    <h1>Algo deu errado</h1>
    <p>O servidor teve um problema. Tente de novo daqui a pouco.</p>
    <p><a class="button pill ghost nav-button" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

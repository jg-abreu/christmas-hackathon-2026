@extends('layouts.app')
@section('title', 'Página não encontrada')
@section('content')
    <h1>Página não encontrada</h1>
    <p>Confira o link.</p>
    <p><a class="nav" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

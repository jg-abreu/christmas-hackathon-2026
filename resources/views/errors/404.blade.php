@extends('layouts.app')
@section('title', 'Página não encontrada')
@section('content')
    <h1>Página não encontrada</h1>
    <p>O link pode estar incompleto. Confira se ele foi copiado inteiro.</p>
    <p><a class="button pill ghost nav-button" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

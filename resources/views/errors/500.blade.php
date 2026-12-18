@extends('layouts.app')
@section('title', 'Algo deu errado')
@section('content')
    <h1>Algo deu errado</h1>
    <p>Tente de novo em instantes.</p>
    <p><a href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

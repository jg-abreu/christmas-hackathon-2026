@extends('layouts.app')
@section('title', 'Esta auditoria já foi concluída')
@section('content')
    <h1>Esta auditoria já foi concluída</h1>
    <p>Uma auditoria concluída não muda mais. Para comparar, refaça a auditoria.</p>
    <p><a class="nav" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

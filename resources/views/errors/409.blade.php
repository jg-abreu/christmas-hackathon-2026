@extends('layouts.app')
@section('title', 'Esta auditoria já foi concluída')
@section('content')
    <h1>Esta auditoria já foi concluída</h1>
    <p>Depois de concluída, a auditoria não muda mais. Para ver o que mudou na rua, refaça a auditoria.</p>
    <p><a class="button pill ghost nav-button" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

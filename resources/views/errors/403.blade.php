@extends('layouts.app')
@section('title', 'Só quem tem o link de edição pode mudar esta auditoria')
@section('content')
    <h1>Só quem tem o link de edição pode mudar esta auditoria</h1>
    <p>Peça o link a quem criou a auditoria e abra no seu celular. Depois disso, você consegue fazer marcações.</p>
    <p><a class="button pill ghost nav-button" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

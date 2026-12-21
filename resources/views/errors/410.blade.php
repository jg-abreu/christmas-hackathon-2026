@extends('layouts.app')
@section('title', 'Auditoria tirada do ar')
@section('content')
    <h1>Esta auditoria foi tirada do ar</h1>
    <p>Quem fez a auditoria tirou ela do painel, e o link de leitura parou de funcionar. O link está certo: não precisa copiar de novo.</p>
    <p><a class="nav" href="{{ route('panel.index') }}">Ver o painel por bairro</a> · <a class="nav" href="{{ route('home') }}">Voltar ao início</a></p>
@endsection

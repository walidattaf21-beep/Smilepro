@extends('layouts.dashboard')

@section('title', 'Mijn dashboard')

@section('dashboard')
    <p class="label">Mijn dashboard</p>
    <h1 class="pagina-titel">Welkom, {{ Auth::user()->name }}.</h1>
    <p class="dashboard-intro">Vanaf hier regelt u alles voor uw account. Kies in het menu waar u naartoe wilt.</p>
@endsection

@extends('layouts.app')
@section('title', 'Доступ запрещён')
@section('description', 'У вас нет прав для выполнения этого действия.')

@section('content')
<section class="section error-page">
    <div class="container narrow panel center">
        <p class="error-code" aria-hidden="true">403</p>
        <h1>Доступ запрещён</h1>
        <p class="lead">У вас нет прав для выполнения этого действия.</p>
        <a class="button" href="{{ url('/') }}">На главную</a>
    </div>
</section>
@endsection

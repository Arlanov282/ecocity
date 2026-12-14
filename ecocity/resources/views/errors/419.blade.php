@extends('layouts.app')
@section('title', 'Сеанс устарел')
@section('description', 'Время действия страницы истекло. Обновите страницу и повторите действие.')

@section('content')
<section class="section error-page">
    <div class="container narrow panel center">
        <p class="error-code" aria-hidden="true">419</p>
        <h1>Сеанс устарел</h1>
        <p class="lead">Время действия страницы истекло. Обновите страницу и повторите действие.</p>
        <a class="button" href="{{ url('/') }}">На главную</a>
    </div>
</section>
@endsection

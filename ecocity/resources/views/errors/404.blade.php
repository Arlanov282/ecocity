@extends('layouts.app')
@section('title', 'Страница не найдена')
@section('description', 'Такой страницы нет или она была удалена.')

@section('content')
<section class="section error-page">
    <div class="container narrow panel center">
        <p class="error-code" aria-hidden="true">404</p>
        <h1>Страница не найдена</h1>
        <p class="lead">Такой страницы нет или она была удалена.</p>
        <a class="button" href="{{ url('/') }}">На главную</a>
    </div>
</section>
@endsection

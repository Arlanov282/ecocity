@extends('layouts.app')
@section('title', 'Слишком много запросов')
@section('description', 'Вы отправили слишком много запросов. Пожалуйста, повторите попытку позже.')

@section('content')
<section class="section error-page">
    <div class="container narrow panel center">
        <p class="error-code" aria-hidden="true">429</p>
        <h1>Слишком много запросов</h1>
        <p class="lead">Вы отправили слишком много запросов. Пожалуйста, повторите попытку позже.</p>
        <a class="button" href="{{ url('/') }}">На главную</a>
    </div>
</section>
@endsection

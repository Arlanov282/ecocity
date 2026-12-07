@extends('layouts.app')
@section('title', 'Заявка принята')
@section('description', 'Спасибо! Ваша заявка волонтёра EcoCity принята и будет рассмотрена администратором.')

@section('content')
<section class="section">
    <div class="container">
        <div class="panel">
            <h1>Спасибо! Заявка №{{ $id }} принята</h1>
            <p>Администратор рассмотрит её в ближайшее время. Если заявка будет одобрена, на вашу почту придёт временный пароль для входа на платформу.</p>
            <a class="btn" href="{{ route('home') }}">На главную</a>
        </div>
    </div>
</section>
@endsection

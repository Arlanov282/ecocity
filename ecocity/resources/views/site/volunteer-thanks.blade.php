@extends('layouts.app')
@section('title', 'Заявка принята')
@section('description', 'Спасибо! Ваша заявка волонтёра EcoCity принята и будет рассмотрена администратором.')

@section('content')
<section class="section">
    <div class="container narrow panel center">
        <img src="{{ asset('images/icons/hand-heart.svg') }}" alt="" width="64" height="64">
        <h1>Спасибо за заявку!</h1>
        <p class="lead">Номер вашей заявки: <strong>№{{ $number }}</strong>.</p>
        <p>Администратор рассмотрит её в ближайшее время. При одобрении на указанную почту придёт письмо с данными для входа.</p>
        <a class="button" href="{{ route('events.index') }}">Посмотреть мероприятия</a>
    </div>
</section>
@endsection

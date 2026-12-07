@extends('mail.layout')
@section('body')
    <p>Здравствуйте, {{ $name }}!</p>
    <p>К сожалению, ваша заявка волонтёра отклонена.</p>
    <p>Причина: {{ $reason }}</p>
    <p>Вы можете зарегистрироваться на платформе самостоятельно: <a href="{{ route('register') }}">{{ route('register') }}</a></p>
@endsection

@extends('mail.layout')
@section('content')
    <p>Здравствуйте, {{ $name }}!</p>
    <p>К сожалению, ваша заявка на вступление в сообщество волонтёров EcoCity отклонена.</p>
    <p>Причина:</p>
    <p style="white-space: pre-line">{{ $reason }}</p>
    <p>Вы можете зарегистрироваться на платформе самостоятельно: <a href="{{ route('register') }}">{{ route('register') }}</a></p>
@endsection

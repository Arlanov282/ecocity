@extends('mail.layout')
@section('content')
    <p>Здравствуйте, {{ $name }}!</p>
    <p>Ваша заявка на вступление в сообщество волонтёров EcoCity одобрена. Для вас создана учётная запись.</p>
    <p>Логин: <strong>{{ $login }}</strong><br>Временный пароль: <strong>{{ $temporaryPassword }}</strong></p>
    <p>При первом входе система попросит сменить временный пароль: <a href="{{ route('login') }}">{{ route('login') }}</a></p>
@endsection

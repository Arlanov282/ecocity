@extends('mail.layout')
@section('body')
    <p>Здравствуйте, {{ $name }}!</p>
    <p>Ваша заявка волонтёра одобрена. Для вас создана учётная запись EcoCity.</p>
    <p>Логин: {{ $email }}<br>Временный пароль: <strong>{{ $password }}</strong></p>
    <p>При первом входе система попросит сменить пароль: <a href="{{ route('login') }}">{{ route('login') }}</a></p>
@endsection

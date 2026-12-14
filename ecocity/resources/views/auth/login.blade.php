@extends('layouts.app')
@section('title', 'Вход')
@section('description', 'Вход в учётную запись EcoCity для волонтёров, капитанов команд и администраторов.')

@section('content')
<section class="section">
    <div class="container narrow">
        <h1>Вход</h1>
        <form class="form panel" method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf
            <div class="field">
                <label for="email">Электронная почта</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-error field="email" />
            </div>
            <div class="field">
                <label for="password">Пароль</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <x-error field="password" />
            </div>
            <div class="field">
                <label class="choice">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Запомнить меня</span>
                </label>
            </div>
            <button class="button" type="submit">Войти</button>
            <p class="form-footer">Нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
        </form>
    </div>
</section>
@endsection

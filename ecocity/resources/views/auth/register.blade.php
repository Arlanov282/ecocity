@extends('layouts.app')
@section('title', 'Регистрация')
@section('description', 'Создайте учётную запись EcoCity, чтобы вступить в команду волонтёров и участвовать в экологических мероприятиях.')

@section('content')
<section class="section">
    <div class="container narrow">
        <h1>Регистрация</h1>
        <form class="form panel" method="POST" action="{{ route('register.store') }}" novalidate>
            @csrf
            <div class="field">
                <label for="name">Имя <span aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required minlength="2" maxlength="100" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                <x-error field="name" />
            </div>
            <div class="field">
                <label for="phone">Номер телефона <span aria-hidden="true">*</span></label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel" aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
                <p class="hint" id="phone-hint">Например: +7 (701) 123-45-67 или 87011234567</p>
                <x-error field="phone" />
            </div>
            <div class="field">
                <label for="email">Электронная почта <span aria-hidden="true">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-error field="email" />
            </div>
            <div class="field">
                <label for="password">Пароль <span aria-hidden="true">*</span></label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                <p class="hint" id="password-hint">Не менее 8 символов, минимум одна буква и одна цифра.</p>
                <x-error field="password" />
            </div>
            <div class="field">
                <label for="password_confirmation">Подтверждение пароля <span aria-hidden="true">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button class="button" type="submit">Зарегистрироваться</button>
            <p class="form-footer">Уже есть учётная запись? <a href="{{ route('login') }}">Войти</a></p>
        </form>
    </div>
</section>
@endsection

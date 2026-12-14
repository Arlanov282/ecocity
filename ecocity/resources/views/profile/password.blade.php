@extends('layouts.app')
@section('title', 'Смена пароля')
@section('description', 'Смена пароля учётной записи EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow">
        <h1>Смена пароля</h1>
        <form class="form panel" method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            @method('PUT')
            <div class="field">
                <label for="current_password">Текущий пароль</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                <x-error field="current_password" />
            </div>
            <div class="field">
                <label for="password">Новый пароль</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                <p class="hint" id="password-hint">Не менее 8 символов, минимум одна буква и одна цифра. После смены остальные сеансы будут завершены.</p>
                <x-error field="password" />
            </div>
            <div class="field">
                <label for="password_confirmation">Подтверждение нового пароля</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button class="button" type="submit">Сменить пароль</button>
        </form>
    </div>
</section>
@endsection

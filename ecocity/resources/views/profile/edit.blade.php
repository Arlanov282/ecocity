@extends('layouts.app')
@section('title', 'Редактирование профиля')
@section('description', 'Изменение имени, телефона и электронной почты в профиле EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow">
        <h1>Редактирование профиля</h1>
        <form class="form panel" method="POST" action="{{ route('profile.update') }}" novalidate>
            @csrf
            @method('PUT')
            <div class="field">
                <label for="name">Имя</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="100" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                <x-error field="name" />
            </div>
            <div class="field">
                <label for="phone">Телефон</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', fmt_phone($user->phone)) }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                <x-error field="phone" />
            </div>
            <div class="field">
                <label for="email">Электронная почта</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-error field="email" />
            </div>
            <div class="actions">
                <button class="button" type="submit">Сохранить</button>
                <a class="button button--ghost-dark" href="{{ route('profile') }}">Отмена</a>
            </div>
        </form>
    </div>
</section>
@endsection

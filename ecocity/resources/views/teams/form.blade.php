@extends('layouts.app')
@php($editing = $team->exists)
@section('title', $editing ? 'Редактирование команды' : 'Новая команда')
@section('description', 'Создание и редактирование команды волонтёров EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow">
        <h1>{{ $editing ? 'Редактирование команды' : 'Новая команда' }}</h1>
        <form class="form panel" method="POST" action="{{ $editing ? route('teams.update', $team) : route('teams.store') }}" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="field">
                <label for="name">Название <span aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $team->name) }}" required minlength="3" maxlength="50" aria-describedby="name-hint @error('name') name-error @enderror" @error('name') aria-invalid="true" @enderror>
                <p class="hint" id="name-hint">От 3 до 50 символов, уникальное (без учёта регистра и лишних пробелов).</p>
                <x-error field="name" />
            </div>
            <div class="field">
                <label for="description">Описание</label>
                <textarea id="description" name="description" rows="6" maxlength="2000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $team->description) }}</textarea>
                <x-error field="description" />
            </div>
            @unless ($editing)<p class="hint">Вы станете капитаном и первым участником команды.</p>@endunless
            <div class="actions">
                <button class="button" type="submit">{{ $editing ? 'Сохранить' : 'Создать команду' }}</button>
                <a class="button button--ghost-dark" href="{{ $editing ? route('teams.show', $team) : route('teams.index') }}">Отмена</a>
            </div>
        </form>
    </div>
</section>
@endsection

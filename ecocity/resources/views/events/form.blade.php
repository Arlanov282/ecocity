@extends('layouts.app')
@use('App\Support\LocalTime')
@use('App\Enums\EventStatus')
@php($editing = $event->exists)
@php($locked = $editing && in_array($event->status, [EventStatus::Closed, EventStatus::Completed, EventStatus::Cancelled], true))
@section('title', $editing ? 'Редактирование: '.$event->title : 'Новое мероприятие')
@section('description', 'Создание и редактирование экологического мероприятия EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow">
        <h1>{{ $editing ? 'Редактирование мероприятия' : 'Новое мероприятие' }}</h1>
        @if ($editing)
            <p>Статус: <x-status :status="$event->status" /> · версия записи {{ $event->version }}</p>
        @endif
        <form class="form panel" method="POST" action="{{ $editing ? route('events.update', $event) : route('events.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
                {{-- Версия записи для оптимистической блокировки --}}
                <input type="hidden" name="version" value="{{ $event->version }}">
            @endif

            <div class="field">
                <label for="title">Название <span aria-hidden="true">*</span></label>
                <input id="title" name="title" type="text" value="{{ old('title', $event->title) }}" required minlength="5" maxlength="150" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                <x-error field="title" />
            </div>
            <div class="field">
                <label for="direction_id">Направление деятельности <span aria-hidden="true">*</span></label>
                <select id="direction_id" name="direction_id" required @error('direction_id') aria-invalid="true" aria-describedby="direction_id-error" @enderror>
                    <option value="">— выберите —</option>
                    @foreach ($directions as $d)
                        <option value="{{ $d->id }}" @selected((string) old('direction_id', $event->direction_id) === (string) $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
                <x-error field="direction_id" />
            </div>
            <div class="field">
                <label for="description">Описание <span aria-hidden="true">*</span></label>
                <textarea id="description" name="description" rows="8" required minlength="50" maxlength="10000" aria-describedby="description-hint @error('description') description-error @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $event->description) }}</textarea>
                <p class="hint" id="description-hint">От 50 до 10 000 символов.</p>
                <x-error field="description" />
            </div>

            <fieldset class="field-group">
                <legend>Проведение (время Asia/Almaty)</legend>
                @if ($locked)<p class="hint">В текущем статусе дату, время и лимит участников изменить нельзя.</p>@endif
                <div class="grid-2">
                    <div class="field">
                        <label for="starts_at">Начало <span aria-hidden="true">*</span></label>
                        <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', LocalTime::input($event->starts_at)) }}" required @readonly($locked) @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror>
                        <x-error field="starts_at" />
                    </div>
                    <div class="field">
                        <label for="ends_at">Окончание <span aria-hidden="true">*</span></label>
                        <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', LocalTime::input($event->ends_at)) }}" required @readonly($locked) aria-describedby="ends_at-hint @error('ends_at') ends_at-error @enderror" @error('ends_at') aria-invalid="true" @enderror>
                        <p class="hint" id="ends_at-hint">Позже начала, не более 12 часов.</p>
                        <x-error field="ends_at" />
                    </div>
                </div>
            </fieldset>

            <div class="field">
                <label for="address">Адрес места проведения <span aria-hidden="true">*</span></label>
                <input id="address" name="address" type="text" value="{{ old('address', $event->address) }}" required maxlength="255" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                <x-error field="address" />
            </div>
            <div class="field">
                <label for="capacity">Максимальное количество участников <span aria-hidden="true">*</span></label>
                <input id="capacity" name="capacity" type="number" min="{{ config('ecocity.min_team_size') }}" max="1000" step="1" value="{{ old('capacity', $event->capacity) }}" required @readonly($locked) aria-describedby="capacity-hint @error('capacity') capacity-error @enderror" @error('capacity') aria-invalid="true" @enderror>
                <p class="hint" id="capacity-hint">От {{ config('ecocity.min_team_size') }} до 1000. Считаются люди, а не команды.</p>
                <x-error field="capacity" />
            </div>

            <fieldset class="field-group">
                <legend>Период регистрации (время Asia/Almaty)</legend>
                <div class="grid-2">
                    <div class="field">
                        <label for="registration_starts_at">Начало регистрации <span aria-hidden="true">*</span></label>
                        <input id="registration_starts_at" name="registration_starts_at" type="datetime-local" value="{{ old('registration_starts_at', LocalTime::input($event->registration_starts_at)) }}" required @error('registration_starts_at') aria-invalid="true" aria-describedby="registration_starts_at-error" @enderror>
                        <x-error field="registration_starts_at" />
                    </div>
                    <div class="field">
                        <label for="registration_ends_at">Окончание регистрации <span aria-hidden="true">*</span></label>
                        <input id="registration_ends_at" name="registration_ends_at" type="datetime-local" value="{{ old('registration_ends_at', LocalTime::input($event->registration_ends_at)) }}" required @error('registration_ends_at') aria-invalid="true" aria-describedby="registration_ends_at-error" @enderror>
                        <x-error field="registration_ends_at" />
                    </div>
                </div>
            </fieldset>

            <div class="field">
                <label for="image">Изображение</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-hint @error('image') image-error @enderror" @error('image') aria-invalid="true" @enderror>
                <p class="hint" id="image-hint">JPEG, PNG или WebP, не более 2 МБ, не менее 800×450 px. Будет обрезано до 16:9.</p>
                <x-error field="image" />
                @if ($editing && $event->image)
                    <img class="form-preview" src="{{ $event->imageUrl('preview') }}" alt="Текущее изображение" width="400" height="225">
                    <label class="choice"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))><span>Удалить изображение</span></label>
                @endif
            </div>

            <div class="actions">
                <button class="button" type="submit">{{ $editing ? 'Сохранить' : 'Создать черновик' }}</button>
                <a class="button button--ghost-dark" href="{{ $editing ? route('events.show', $event) : route('events.index') }}">Отмена</a>
            </div>
        </form>
    </div>
</section>
@endsection

@extends('layouts.app')
@section('public', true)
@section('title', 'Как стать волонтёром')
@section('description', 'Пять шагов, чтобы стать волонтёром EcoCity: подайте заявку, создайте команду или присоединитесь к существующей и выберите экологическое мероприятие.')
@section('og_image', asset('images/volunteer.jpg'))

@section('content')
<section class="page-hero">
    <div class="container">
        <h1>Как стать волонтёром</h1>
        <p class="lead">Участие в мероприятиях EcoCity возможно только в составе команды. Вот как начать.</p>
    </div>
</section>

<section class="section" aria-labelledby="steps-title">
    <div class="container">
        <h2 id="steps-title" class="section-title">Инструкция для волонтёров</h2>
        <ol class="steps">
            <li><h3>Познакомьтесь с EcoCity</h3><p>Узнайте <a href="{{ route('about') }}">о нашей деятельности</a> и направлениях работы.</p></li>
            <li><h3>Подайте заявку</h3><p>Отправьте предварительную заявку на вступление в сообщество волонтёров или сразу <a href="{{ route('register') }}">зарегистрируйтесь на платформе</a>.</p></li>
            <li><h3>Найдите команду</h3><p>Создайте свою команду или присоединитесь к существующей.</p></li>
            <li><h3>Выберите мероприятие</h3><p>Подберите подходящее <a href="{{ route('events.index') }}">экологическое мероприятие</a>.</p></li>
            <li><h3>Участвуйте</h3><p>Примите участие в мероприятии вместе с командой.</p></li>
        </ol>
    </div>
</section>

<section class="section section--mint" aria-labelledby="form-title">
    <div class="container narrow">
        <h2 id="form-title" class="section-title">Предварительная заявка</h2>
        @auth
            <div class="panel">
                <p>Вы уже участник сообщества EcoCity. Найдите команду или создайте свою, чтобы участвовать в мероприятиях.</p>
                <a class="button" href="{{ route('teams.index') }}">Перейти к командам</a>
            </div>
        @else
            <form class="form panel" method="POST" action="{{ route('volunteer.store') }}" novalidate>
                @csrf
                <p class="form-hint">Поля, отмеченные <span aria-hidden="true">*</span><span class="visually-hidden">звёздочкой</span>, обязательны.</p>

                {{-- Ловушка для ботов: поле скрыто от людей --}}
                <div class="hp" aria-hidden="true">
                    <label for="website">Не заполняйте это поле</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="field">
                    <label for="full_name">Имя и фамилия <span aria-hidden="true">*</span></label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required minlength="2" maxlength="100" autocomplete="name"
                           aria-describedby="full_name-hint @error('full_name') full_name-error @enderror" @error('full_name') aria-invalid="true" @enderror>
                    <p class="hint" id="full_name-hint">Например: Айгерим Сеитова. Только буквы, пробел и дефис.</p>
                    <x-error field="full_name" />
                </div>

                <div class="field">
                    <label for="email">Электронная почта <span aria-hidden="true">*</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191" autocomplete="email"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    <x-error field="email" />
                    @if (session(\App\Http\Requests\VolunteerApplicationRequest::EMAIL_REGISTERED_FLAG))
                        <p class="field-note"><a href="{{ route('login') }}">Войти в учётную запись</a></p>
                    @endif
                </div>

                <div class="field">
                    <label for="phone">Номер телефона <span aria-hidden="true">*</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel"
                           aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
                    <p class="hint" id="phone-hint">Формат: +7 (701) 123-45-67</p>
                    <x-error field="phone" />
                </div>

                <fieldset class="field" @error('format') aria-describedby="format-error" @enderror>
                    <legend>Формат участия <span aria-hidden="true">*</span></legend>
                    @foreach (\App\Enums\ParticipationFormat::cases() as $format)
                        <label class="choice">
                            <input type="radio" name="format" value="{{ $format->value }}" required @checked(old('format', 'individual') === $format->value)>
                            <span>{{ $format->label() }}</span>
                        </label>
                    @endforeach
                    <x-error field="format" />
                </fieldset>

                <div class="field">
                    <label for="team_name">Название команды</label>
                    <input id="team_name" name="team_name" type="text" value="{{ old('team_name') }}" maxlength="50"
                           aria-describedby="team_name-hint @error('team_name') team_name-error @enderror" @error('team_name') aria-invalid="true" @enderror>
                    <p class="hint" id="team_name-hint">Обязательно при участии в составе команды. При индивидуальном участии не сохраняется.</p>
                    <x-error field="team_name" />
                </div>

                <div class="field">
                    <label for="direction_id">Предпочтительное направление <span aria-hidden="true">*</span></label>
                    <select id="direction_id" name="direction_id" required @error('direction_id') aria-invalid="true" aria-describedby="direction_id-error" @enderror>
                        <option value="">— выберите направление —</option>
                        @foreach ($directions as $direction)
                            <option value="{{ $direction->id }}" @selected((string) old('direction_id') === (string) $direction->id)>{{ $direction->name }}</option>
                        @endforeach
                    </select>
                    <x-error field="direction_id" />
                </div>

                <fieldset class="field" @error('time_slots') aria-describedby="time_slots-error" @enderror>
                    <legend>Удобное время для участия <span aria-hidden="true">*</span></legend>
                    @foreach (\App\Enums\TimeSlot::cases() as $slot)
                        <label class="choice">
                            <input type="checkbox" name="time_slots[]" value="{{ $slot->value }}" @checked(in_array($slot->value, (array) old('time_slots', []), true))>
                            <span>{{ $slot->label() }}</span>
                        </label>
                    @endforeach
                    <x-error field="time_slots" />
                </fieldset>

                <div class="field">
                    <label for="comment">Комментарий</label>
                    <textarea id="comment" name="comment" rows="4" maxlength="1000" aria-describedby="comment-hint @error('comment') comment-error @enderror">{{ old('comment') }}</textarea>
                    <p class="hint" id="comment-hint">Необязательно, не более 1000 символов.</p>
                    <x-error field="comment" />
                </div>

                <div class="field">
                    <label class="choice">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
                        <span>Я согласен(на) на обработку персональных данных <span aria-hidden="true">*</span></span>
                    </label>
                    <x-error field="consent" />
                </div>

                <button class="button button--accent" type="submit">Отправить заявку</button>
            </form>
        @endauth
    </div>
</section>
@endsection

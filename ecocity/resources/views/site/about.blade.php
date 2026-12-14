@extends('layouts.app')
@section('public', true)
@section('title', 'О компании')
@section('description', 'EcoCity организует экологические мероприятия по уборке парков, скверов, улиц и берегов водоёмов Астаны. Миссия, принципы и направления деятельности.')
@section('og_image', asset('images/about-team.jpg'))

@section('content')
<section class="page-hero">
    <div class="container">
        <h1>О компании EcoCity</h1>
        <p class="lead">Компания, которая организует экологические мероприятия по уборке городских территорий, парков, скверов и берегов водоёмов.</p>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div>
            <p>EcoCity привлекает волонтёров, запускает экологические инициативы и помогает добровольцам объединяться в команды.</p>
            <p>Мы работаем вместе с городскими службами, школами, университетами и бизнесом. Каждое мероприятие готовим заранее: согласовываем территорию, обеспечиваем участников инвентарём и организуем вывоз собранных отходов.</p>
        </div>
        <img class="rounded" src="{{ asset('images/about-team.jpg') }}" alt="Команда волонтёров EcoCity после уборки" width="600" height="400" loading="lazy">
    </div>
</section>

<section class="section section--mint" aria-labelledby="principles-title">
    <div class="container">
        <h2 id="principles-title" class="section-title">Миссия и принципы</h2>
        <p class="lead">Сделать заботу о городской среде привычкой каждого жителя.</p>
        <ul class="principles">
            <li><strong>Открытость</strong> — участвовать в наших мероприятиях может каждый с 14 лет.</li>
            <li><strong>Безопасность</strong> — каждое мероприятие начинается с инструктажа, все участники получают средства защиты.</li>
            <li><strong>Ответственность</strong> — собранные отходы мы сортируем и отправляем на переработку.</li>
            <li><strong>Командная работа</strong> — вместе мы добиваемся большего, чем поодиночке.</li>
            <li><strong>Уважение к природе</strong> — бережно относимся к растениям, животным и водоёмам.</li>
        </ul>
    </div>
</section>

<section class="section" aria-labelledby="directions-title">
    <div class="container">
        <h2 id="directions-title" class="section-title">Направления деятельности</h2>
        <ul class="directions">
            @foreach ($directions as $direction)
                <li class="direction">
                    <img src="{{ $direction->iconUrl() }}" alt="" width="48" height="48">
                    <h3>{{ $direction->name }}</h3>
                    <p>{{ $direction->description }}</p>
                    <p class="direction__count">Мероприятий: {{ $direction->published_count }}</p>
                    <a class="link-arrow" href="{{ route('events.index', ['direction' => $direction->slug]) }}">Смотреть мероприятия<span class="visually-hidden"> направления «{{ $direction->name }}»</span></a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="section section--mint" aria-labelledby="why-title">
    <div class="container split">
        <img class="rounded" src="{{ asset('images/event-sorting.jpg') }}" alt="Раздельный сбор отходов на мероприятии EcoCity" width="600" height="400" loading="lazy">
        <div>
            <h2 id="why-title" class="section-title">Почему волонтёрство важно</h2>
            <p>Волонтёры — сердце EcoCity. Городские службы не всегда успевают поддерживать порядок на каждой территории, а участие жителей помогает быстро решать проблемы загрязнения.</p>
            <p>Человек, который однажды собрал мусор в парке, уже никогда не бросит его там сам, — так волонтёрство меняет отношение людей к своему городу.</p>
        </div>
    </div>
</section>

<x-stats :stats="$stats" />
@endsection

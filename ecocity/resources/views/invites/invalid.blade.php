@extends('layouts.app')
@section('title', 'Приглашение недействительно')
@section('description', 'Ссылка-приглашение недействительна или срок её действия истёк.')

@section('content')
<section class="section">
    <div class="container narrow panel center">
        <h1>Приглашение недействительно</h1>
        <p class="lead">{{ __('messages.invite_invalid') }}</p>
        <a class="button" href="{{ route('home') }}">На главную</a>
    </div>
</section>
@endsection

<?php

namespace Tests;

use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Каждый тест работает на свежих демонстрационных данных (Приложение А) в транзакции. */
    protected bool $seed = true;

    protected function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    protected function team(string $name): Team
    {
        return Team::where('name', $name)->firstOrFail();
    }

    /** Мероприятие по номеру из Приложения А (порядок создания в сидере). */
    protected function event(int $n): Event
    {
        return Event::orderBy('id')->skip($n - 1)->firstOrFail();
    }
}

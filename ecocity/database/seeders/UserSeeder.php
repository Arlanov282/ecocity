<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public const NAMES = [
        1 => 'Алия Нурланова', 'Ержан Касымов', 'Мадина Сеитова', 'Тимур Абдрахманов', 'Дана Жумабаева',
        'Арман Бекетов', 'Сабина Омарова', 'Нурсултан Ибраев', 'Камила Есенова', 'Руслан Ахметов',
        'Айжан Мухамедова', 'Олжас Смагулов', 'Асель Тулегенова', 'Даурен Сарсенов', 'Гульнара Ким',
        'Ильяс Нуркенов', 'Жанна Алиева', 'Бауыржан Оспанов', 'Анель Кенжебекова', 'Максим Петров',
        'Динара Султанова', 'Санжар Утебаев', 'Елена Смирнова', 'Аслан Жаксыбеков', 'Карина Ли',
        'Ерлан Тлеубаев', 'Айгуль Рахимова', 'Виктор Ким', 'Самал Ержанова', 'Нурлан Бекболатов',
    ];

    public function run(): void
    {
        $this->make('Администратор EcoCity', 'admin@ecocity.wsk', '+77010000001', Hash::make('adminpass'), UserRole::Admin, -90);
        $this->make('Второй администратор', 'admin2@ecocity.wsk', '+77010000002', Hash::make('adminpass2'), UserRole::Admin, -90);

        $hash = Hash::make('userpass1');
        foreach (self::NAMES as $i => $name) {
            $user = $this->make($name, sprintf('user%02d@ecocity.wsk', $i), sprintf('+770112345%02d', $i), $hash, UserRole::User, -70 + $i);
            if ($i === 30) {
                $user->forceFill([
                    'is_blocked' => true,
                    'blocked_reason' => 'Нарушение правил сообщества',
                    'blocked_at' => SeedClock::days(-3),
                ])->save();
            }
        }
    }

    private function make(string $name, string $email, string $phone, string $hash, UserRole $role, int $createdDays): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'phone' => $phone]);
        // Хеш уже готов — пишем напрямую, минуя каст hashed.
        $user->forceFill([
            'password' => $hash,
            'role' => $role,
            'must_change_password' => false,
            'created_at' => SeedClock::days($createdDays),
            'updated_at' => SeedClock::days($createdDays),
        ])->save();

        return $user;
    }

    public static function id(int $n): int
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->value('id');
    }

    public static function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }
}

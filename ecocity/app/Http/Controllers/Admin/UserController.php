<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Http\Requests\Admin\FilterRequest;
use App\Models\User;
use App\Services\UserAdminService;
use App\Support\Csv;
use App\Support\LocalTime;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(FilterRequest $request): View
    {
        return view('admin.users.index', [
            'users' => $this->query($request)->paginate(15)->withQueryString(),
        ]);
    }

    /** Экспорт текущей выборки (фильтры и сортировка, без пагинации) в CSV для Excel. */
    public function export(FilterRequest $request): StreamedResponse
    {
        $query = $this->query($request);

        return Csv::download('users-'.now()->format('Ymd-His').'.csv',
            ['Имя', 'Телефон', 'Email', 'Команда', 'Капитан', 'Статус', 'Дата регистрации'],
            $query->lazy(500)->map(fn (User $u) => [
                $u->name,
                Phone::format($u->phone),
                $u->email,
                $u->activeMembership?->team?->name ?? '',
                $u->activeMembership?->is_captain ? 'Да' : '',
                $u->is_blocked ? 'Заблокирован' : 'Активен',
                LocalTime::format($u->created_at),
            ]),
        );
    }

    public function block(BlockUserRequest $request, User $user, UserAdminService $service): RedirectResponse
    {
        $service->block($user, $request->user(), $request->validated('reason'));

        return back()->with('success', __('flash.user_blocked'));
    }

    public function unblock(Request $request, User $user, UserAdminService $service): RedirectResponse
    {
        $this->authorize('admin');
        $service->unblock($user, $request->user());

        return back()->with('success', __('flash.user_unblocked'));
    }

    private function query(FilterRequest $request): Builder
    {
        $query = User::query()->with('activeMembership.team');

        if ($q = trim((string) $request->input('q'))) {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $digits = Phone::searchDigits($q);
            $query->where(function (Builder $w) use ($like, $digits) {
                $w->where('name', 'like', $like)->orWhere('email', 'like', $like);
                if ($digits !== null) {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }
        match ($request->input('team')) {
            'with' => $query->whereHas('activeMembership'),
            'without' => $query->whereDoesntHave('activeMembership'),
            default => null,
        };
        match ($request->input('state')) {
            'active' => $query->where('is_blocked', false),
            'blocked' => $query->where('is_blocked', true),
            default => null,
        };
        match ($request->input('sort', '-created')) {
            'name' => $query->orderBy('name')->orderBy('id'),
            '-name' => $query->orderByDesc('name')->orderBy('id'),
            'created' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query;
    }
}

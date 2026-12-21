<?php

namespace App\Admin\Controllers;

use App\Admin\Access;
use App\Admin\Actions\UpdatePlayer;
use App\Admin\Requests\PlayerRequest;
use App\Admin\Tables\Cell;
use App\Admin\Tables\Listing;
use App\Admin\Tables\Players;
use App\Engine\Enums\ItemType;
use App\Facades\Vars;
use App\Models\Fleet;
use App\Models\Message;
use App\Models\Planet;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

final class UserController
{
	public function index(Listing $listing, Players $players): Response
	{
		return $listing->render(
			resource: 'users',
			query: $players->query(),
			columns: [
				'id', 'username', 'status', 'email', 'coordinates', 'race', 'sex',
				'created_at', 'onlinetime', 'blocked_at',
			],
			sortable: ['id', 'username', 'email', 'race', 'sex', 'created_at', 'onlinetime', 'blocked_at'],
			row: $players->row(...),
			exact: ['id'],
			searchable: ['username', 'email'],
			scopes: $players->scopes(),
			metrics: $players->metrics(...),
		);
	}

	public function create(): Response
	{
		return Inertia::render('Player', [
			'resource' => 'users',
			'values' => ['username' => '', 'email' => '', 'password' => ''],
		]);
	}

	public function store(PlayerRequest $request): RedirectResponse
	{
		$data = $request->validated();

		$user = UserService::creation([
			'name' => $data['username'],
			'email' => $data['email'],
			'password' => $data['password'],
		]);

		return to_route('admin.users.edit', $user)->with('admin_notice', __('admin.saved'));
	}

	public function edit(Request $request, User $user): Response
	{
		Access::authorizeUser($user);

		$actor = $request->user();
		$values = $user->only(['username', 'email', 'race', 'sex', 'locale', 'credits', 'avatar', 'about']);
		$values['password'] = '';
		$roles = [];

		if (Access::allows($actor, 'roles')) {
			$values['roles'] = $user->roles->pluck('id')->all();
			$roles = Role::query()
				->where('guard_name', 'web')
				->with('permissions')
				->orderBy('name')
				->get()
				->filter(fn(Role $role) => Access::canManageRole($actor, $role))
				->pluck('name', 'id');
		}

		$officers = [];

		foreach (Vars::getOfficiers() as $code) {
			$key = 'officier_' . $code;
			$officers[] = $key;
			$values[$key] = $user->$key?->format('Y-m-d\TH:i:s');
		}

		$planets = $user->planets()
			->orderBy('id')
			->get()
			->map(fn(Planet $planet) => [
				'id' => $planet->id,
				'name' => Cell::body($planet),
				'coordinates' => $planet->galaxy . ':' . $planet->system . ':' . $planet->planet,
				'planet_type' => $planet->planet_type->title(),
			]);

		$research = collect(Vars::getItemsByType(ItemType::TECH))
			->map(fn(int $id) => [
				'id' => $id,
				'name' => __('main.tech.' . $id),
				'level' => $user->getTechLevel($id),
			])
			->values();

		return Inertia::render('Player', [
			'resource' => 'users',
			'id' => $user->id,
			'title' => $user->username,
			'portrait' => Cell::portrait($user),
			'values' => $values,
			'roles' => $roles,
			'races' => __('main.race'),
			'officers' => $officers,
			'planets' => $planets,
			'research' => $research,
			'links' => $this->links($actor, $user),
			'status' => [
				'blocked_at' => Cell::value($user->blocked_at),
				'blocked' => $user->blocked_at?->isFuture() ?? false,
				'vacation' => Cell::value($user->vacation),
				'delete_time' => Cell::value($user->delete_time),
			],
		]);
	}

	public function update(PlayerRequest $request, User $user, UpdatePlayer $update): RedirectResponse
	{
		$update->handle($user, $request->validated());

		return back()->with('admin_notice', __('admin.saved'));
	}

	private function links(User $actor, User $user): array
	{
		$links = [];

		if (Access::allows($actor, 'alliances') && $user->alliance) {
			$links['alliances'] = [
				'url' => route('admin.alliances.edit', $user->alliance, false),
				'text' => $user->alliance->name,
			];
		}

		foreach (['messages' => Message::class, 'fleets' => Fleet::class] as $resource => $model) {
			if (Access::allows($actor, $resource)) {
				$links[$resource] = [
					'url' => route('admin.' . $resource . '.index', ['user_id' => $user->id], false),
					'text' => $model::query()->where('user_id', $user->id)->count(),
				];
			}
		}

		return $links;
	}
}

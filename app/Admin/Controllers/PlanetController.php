<?php

namespace App\Admin\Controllers;

use App\Admin\Access;
use App\Admin\Actions\ManageConstruction;
use App\Admin\Actions\ManagePlanet;
use App\Admin\Requests\PlanetRequest;
use App\Admin\Tables\Cell;
use App\Admin\Tables\Listing;
use App\Admin\Tables\Records;
use App\Engine\Coordinates;
use App\Engine\Enums\ItemType;
use App\Engine\Enums\PlanetType;
use App\Engine\Enums\QueueType;
use App\Engine\Objects\BuildingObject;
use App\Facades\Galaxy;
use App\Facades\Vars;
use App\Models\Planet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlanetController
{
	protected string $resource = 'planets';

	/** @return Builder<Planet> */
	protected function query(): Builder
	{
		return Planet::query()
			->whereIn('planet_type', [PlanetType::PLANET, PlanetType::MILITARY_BASE])
			->with(['user', 'moon']);
	}

	protected function related(Planet $planet): ?Planet
	{
		return $planet->moon;
	}

	public function index(Listing $listing): Response
	{
		return $listing->render(
			resource: $this->resource,
			query: $this->query(),
			columns: [
				'id', 'name', 'user', 'coordinates', 'planet_type', 'related_body',
				'created_at', 'last_update', 'last_active', 'destroyed_at',
			],
			sortable: ['id', 'name', 'planet_type', 'created_at', 'last_update', 'last_active', 'destroyed_at'],
			row: fn(Planet $planet) => [
				...Records::planet($planet),
				'related_body' => Cell::body($this->related($planet)),
			],
			exact: ['id', 'user_id', 'galaxy', 'system', 'planet'],
			searchable: ['name'],
			scopes: [
				'existing' => fn(Builder $query) => $query->whereNull('destroyed_at'),
				'pending_delete' => fn(Builder $query) => $query->whereNotNull('destroyed_at'),
			],
		);
	}

	public function create(Request $request): Response
	{
		return Inertia::render('Body', [
			'resource' => $this->resource,
			'values' => [
				'name' => '',
				'user_id' => $request->integer('user_id') ?: null,
				'galaxy' => null,
				'system' => null,
				'planet' => null,
			],
		]);
	}

	public function store(PlanetRequest $request): RedirectResponse
	{
		$data = $request->validated();

		$planet = DB::transaction(function () use ($data) {
			$user = User::query()
				->lockForUpdate()
				->findOrFail($data['user_id']);

			$planet = Galaxy::createPlanet(
				new Coordinates($data['galaxy'], $data['system'], $data['planet']),
				$user,
				$data['name'],
			);

			if (!$planet) {
				throw ValidationException::withMessages([
					'planet' => __('admin.planet_creation_failed'),
				]);
			}

			return $planet;
		});

		return to_route('admin.planets.edit', $planet)->with('admin_notice', __('admin.saved'));
	}

	public function edit(Request $request, int $planet): Response
	{
		$planet = $this->query()->with('entities')->findOrFail($planet);
		$related = $this->related($planet);

		$buildings = collect(Vars::getObjectsByType(ItemType::BUILDING))
			->filter(fn($object) => $object instanceof BuildingObject && $object->hasAllowedBuild($planet->planet_type))
			->map(fn(BuildingObject $object) => [
				'id' => $object->getId(),
				'name' => __('main.tech.' . $object->getId()),
				'level' => $planet->getLevel($object->getId()),
			])
			->values();

		$queue = $planet->queue()
			->where('type', QueueType::BUILDING)
			->orderBy('id')
			->get()
			->map(fn($item) => [
				'id' => $item->id,
				'name' => __('main.tech.' . $item->object_id),
				'level' => $item->level,
				'operation' => __('admin.' . $item->operation->value),
				'date' => Cell::value($item->date),
				'date_end' => Cell::value($item->date_end),
			]);

		$canCreateMoon = $planet->planet_type === PlanetType::PLANET
			&& !$related
			&& $planet->user_id
			&& !$planet->destroyed_at
			&& Access::allows($request->user(), 'moons');

		return Inertia::render('Body', [
			'resource' => $this->resource,
			'id' => $planet->id,
			'title' => $planet->name,
			'values' => $planet->only([
				'name', 'user_id', 'galaxy', 'system', 'planet', 'metal', 'crystal', 'deuterium',
				'debris_metal', 'debris_crystal', 'field_max', 'diameter', 'temp_min', 'temp_max',
			]),
			'owner' => Cell::user($planet->user),
			'related' => Cell::body($related),
			'buildings' => $buildings,
			'queue' => $queue,
			'createMoon' => $canCreateMoon
				? route('admin.moons.create', $planet->only(['user_id', 'galaxy', 'system', 'planet']), false)
				: null,
		]);
	}

	public function update(PlanetRequest $request, int $planet, ManagePlanet $manage): RedirectResponse
	{
		$manage->update($this->query()->findOrFail($planet), $request->validated());

		return back()->with('admin_notice', __('admin.saved'));
	}

	public function destroy(Request $request, int $planet, ManagePlanet $manage): RedirectResponse
	{
		$request->validate(['immediate' => 'required|boolean']);

		$manage->destroy($this->query()->findOrFail($planet), $request->boolean('immediate'));

		return to_route('admin.' . $this->resource . '.index')->with('admin_notice', __('admin.saved'));
	}

	public function building(
		Request $request,
		int $planet,
		int $entity,
		ManageConstruction $construction,
	): RedirectResponse {
		$data = $request->validate(['level' => 'required|integer|between:0,1000']);

		$construction->setLevel($this->query()->findOrFail($planet), $entity, $data['level']);

		return back()->with('admin_notice', __('admin.saved'));
	}

	public function queue(
		Request $request,
		int $planet,
		int $queue,
		ManageConstruction $construction,
	): RedirectResponse {
		$data = $request->validate(['action' => 'required|in:delete,complete']);

		$construction->processQueue($this->query()->findOrFail($planet), $queue, $data['action']);

		return back()->with('admin_notice', __('admin.saved'));
	}
}

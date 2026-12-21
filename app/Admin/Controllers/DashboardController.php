<?php

namespace App\Admin\Controllers;

use App\Admin\Access;
use App\Admin\Tables\Players;
use App\Admin\Tables\Records;
use App\Engine\Enums\PlanetType;
use App\Models\Alliance;
use App\Models\Fleet;
use App\Models\Planet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController
{
	private const int ROW_LIMIT = 12;

	public function __invoke(Request $request, Players $players): Response
	{
		$user = $request->user();
		$metrics = [];
		$tables = [];
		$playersOverview = null;

		if (Access::allows($user, 'users')) {
			$population = $players->population();
			$metrics['users'] = $population['total'];
			$metrics['online'] = $population['online'];
			$playersOverview = [
				'registrations' => $players->registrations(),
				'races' => $population['races'],
			];

			$tables['activity'] = [
				'resource' => 'users',
				'columns' => ['id', 'username', 'status', 'coordinates', 'race', 'created_at', 'onlinetime'],
				'rows' => $players->query()
					->orderByDesc('onlinetime')
					->limit(self::ROW_LIMIT)
					->get()
					->map($players->activity(...)),
			];
		}

		if (Access::allows($user, 'planets')) {
			$planets = Planet::query()
				->whereIn('planet_type', [PlanetType::PLANET, PlanetType::MILITARY_BASE])
				->whereNull('destroyed_at');

			$metrics['planets'] = $planets->count();
			$tables['planets'] = [
				'resource' => 'planets',
				'columns' => ['id', 'name', 'user', 'coordinates', 'planet_type', 'last_active'],
				'rows' => $planets
					->with('user')
					->orderByDesc('last_active')
					->limit(self::ROW_LIMIT)
					->get()
					->map(Records::planet(...)),
			];
		}

		if (Access::allows($user, 'fleets')) {
			$metrics['fleets'] = Fleet::query()->count();
			$tables['fleets'] = [
				'resource' => 'fleets',
				'columns' => ['id', 'mission', 'user', 'origin', 'destination', 'arrival'],
				'rows' => Fleet::query()
					->with('user')
					->orderByDesc('id')
					->limit(self::ROW_LIMIT)
					->get()
					->map(Records::fleet(...)),
			];
		}

		if (Access::allows($user, 'alliances')) {
			$metrics['alliances'] = Alliance::query()->count();
			$tables['alliances'] = [
				'resource' => 'alliances',
				'columns' => ['id', 'name', 'tag', 'user', 'members_count', 'created_at'],
				'rows' => Alliance::query()
					->with('user')
					->withCount('members')
					->orderByDesc('id')
					->limit(self::ROW_LIMIT)
					->get()
					->map(Records::alliance(...)),
			];
		}

		return Inertia::render('Dashboard', [
			'resource' => 'dashboard',
			'metrics' => $metrics,
			'players' => $playersOverview,
			'tables' => $tables,
			'updated' => now()->format('H:i:s'),
		]);
	}
}

<?php

namespace App\Engine\Ai\World;

use App\Engine\Enums\PlanetType;
use App\Models\Planet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class DebrisMap
{
	private const RADIUS = 10;
	private const SYSTEMS_PER_SECTOR = 32;

	public function nearby(Planet $origin): array
	{
		$sector = intdiv($origin->system, self::SYSTEMS_PER_SECTOR);
		$key = $this->key($origin->galaxy, $sector);

		$fields = Cache::remember($key, (int) config('ai.world_cache_seconds', 300), function () use ($origin, $sector) {
			$first = $sector * self::SYSTEMS_PER_SECTOR;
			$last = $first + self::SYSTEMS_PER_SECTOR - 1;

			return Planet::query()
				->where('galaxy', $origin->galaxy)
				->where('planet_type', PlanetType::PLANET)
				->whereBetween('system', [$first - self::RADIUS, $last + self::RADIUS])
				->where(function (Builder $query) {
					$query->where('debris_metal', '>', 0)->orWhere('debris_crystal', '>', 0);
				})
				->orderBy('id')
				->get(['system', 'planet', 'debris_metal', 'debris_crystal'])
				->map(fn(Planet $planet) => [
					'system' => $planet->system,
					'planet' => $planet->planet,
					'amount' => $planet->debris_metal + $planet->debris_crystal,
				])
				->all();
		});

		return collect($fields)
			->filter(fn(array $field) => abs($field['system'] - $origin->system) <= self::RADIUS)
			->sortBy(fn(array $field) => abs($field['system'] - $origin->system))
			->take(10)
			->all();
	}

	public function invalidate(int $galaxy, int $system): void
	{
		$first = intdiv(max(0, $system - self::RADIUS), self::SYSTEMS_PER_SECTOR);
		$last = intdiv($system + self::RADIUS, self::SYSTEMS_PER_SECTOR);

		for ($sector = $first; $sector <= $last; $sector++) {
			Cache::forget($this->key($galaxy, $sector));
		}
	}

	private function key(int $galaxy, int $sector): string
	{
		return 'ai:debris:' . $galaxy . ':' . $sector;
	}
}

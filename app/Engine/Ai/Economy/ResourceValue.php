<?php

namespace App\Engine\Ai\Economy;

use App\Models\Planet;
use App\Services\FleetService;

class ResourceValue
{
	public const WEIGHTS = [
		'metal' => 1.0,
		'crystal' => 1.5,
		'deuterium' => 2.0,
	];

	public static function sum(array $resources): float
	{
		$value = 0.0;

		foreach (self::WEIGHTS as $resource => $weight) {
			$value += ($resources[$resource] ?? 0) * $weight;
		}

		return $value;
	}

	public static function loot(array $resources, int $capacity = PHP_INT_MAX): float
	{
		$planet = new Planet(array_intersect_key($resources, self::WEIGHTS));

		return self::sum(FleetService::getSteal($planet, max(0, $capacity)));
	}

	public static function waitHours(Planet $planet, array $price, int $count = 1, array $reserve = []): float
	{
		$production = $planet->getProduction()->getResourceProduction();
		$hours = 0.0;

		foreach (self::WEIGHTS as $resource => $weight) {
			$required = ($price[$resource] ?? 0) * $count + ($reserve[$resource] ?? 0);
			$missing = $required - $planet->{$resource};

			if ($missing <= 0) {
				continue;
			}

			$rate = $production->get($resource);

			if ($rate <= 0) {
				return INF;
			}

			$hours = max($hours, $missing / $rate);
		}

		return $hours;
	}
}

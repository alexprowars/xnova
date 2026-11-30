<?php

namespace App\Engine\Ai\Development;

class UnitTargets
{
	// Уровень шахты металла открывает этап; требования берутся из игрового каталога.
	private const array SUPPORT = [
		202 => ['mine' => 6, 'divisor' => 5, 'minimum' => 2, 'score' => 85],
		203 => ['mine' => 10, 'divisor' => 15, 'minimum' => 2, 'score' => 70],
		209 => ['mine' => 10, 'divisor' => 20, 'minimum' => 1, 'score' => 55],
		216 => ['mine' => 24, 'divisor' => 1000, 'minimum' => 1, 'score' => 45],
	];

	private const array COMBAT = [
		204 => ['mine' => 6, 'divisor' => 1, 'minimum' => 1, 'score' => 60],
		205 => ['mine' => 10, 'divisor' => 5, 'minimum' => 2, 'score' => 65],
		206 => ['mine' => 14, 'divisor' => 8, 'minimum' => 3, 'score' => 80],
		207 => ['mine' => 18, 'divisor' => 15, 'minimum' => 3, 'score' => 85],
		211 => ['mine' => 22, 'divisor' => 40, 'minimum' => 2, 'score' => 75],
		213 => ['mine' => 24, 'divisor' => 50, 'minimum' => 2, 'score' => 75],
		214 => ['mine' => 30, 'divisor' => 1500, 'minimum' => 1, 'score' => 60],
		215 => ['mine' => 22, 'divisor' => 25, 'minimum' => 3, 'score' => 80],
	];

	private const array DEFENSE = [
		401 => ['mine' => 6, 'divisor' => 3, 'minimum' => 5, 'score' => 45],
		402 => ['mine' => 10, 'divisor' => 4, 'minimum' => 1, 'score' => 40],
		403 => ['mine' => 14, 'divisor' => 12, 'minimum' => 2, 'score' => 45],
		404 => ['mine' => 18, 'divisor' => 30, 'minimum' => 2, 'score' => 45],
		405 => ['mine' => 16, 'divisor' => 16, 'minimum' => 2, 'score' => 45],
		406 => ['mine' => 24, 'divisor' => 60, 'minimum' => 1, 'score' => 50],
	];

	private const array SHIELDS = [
		407 => ['mine' => 10, 'reason' => 'Small shield dome'],
		408 => ['mine' => 18, 'reason' => 'Large shield dome'],
	];

	/** @return array<int, array{count: int, score: int, reason: string}> */
	public static function forDevelopment(int $metalLevel, StrategyType $strategy): array
	{
		$scale = max(1, ($metalLevel - 4) ** 2);
		$targets = [];

		$groups = [[self::SUPPORT, 1.0, 'Logistics and support fleet']];

		if ($strategy !== StrategyType::MILITARY) {
			$groups[] = [self::COMBAT, $strategy === StrategyType::ECONOMY ? 0.5 : 1.0, 'Diversify the strike fleet'];
			$groups[] = [self::DEFENSE, 1.0, 'Layered planetary defense'];

			foreach (self::SHIELDS as $id => $shield) {
				if ($metalLevel >= $shield['mine']) {
					$targets[$id] = ['count' => 1, 'score' => 55, 'reason' => $shield['reason']];
				}
			}
		}

		foreach ($groups as [$profiles, $factor, $reason]) {
			foreach ($profiles as $id => $profile) {
				if ($metalLevel < $profile['mine']) {
					continue;
				}

				$targets[$id] = [
					'count' => max($profile['minimum'], (int) ceil($scale * $factor / $profile['divisor'])),
					'score' => $profile['score'],
					'reason' => $reason,
				];
			}
		}

		return $targets;
	}

	/** @return array<int, array{score: int, reason: string}> */
	public static function forMilitaryShipyard(): array
	{
		$targets = [];

		foreach (self::COMBAT as $id => $profile) {
			$targets[$id] = ['score' => $profile['score'] + 25, 'reason' => 'Expand the strike fleet'];
		}

		foreach (self::DEFENSE as $id => $profile) {
			$targets[$id] = ['score' => $profile['score'], 'reason' => 'Layered planetary defense'];
		}

		foreach (self::SHIELDS as $id => $shield) {
			$targets[$id] = ['score' => 55, 'reason' => $shield['reason']];
		}

		return $targets;
	}
}

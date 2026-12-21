<?php

namespace App\Admin\Tables;

use App\Models\Alliance;
use App\Models\Fleet;
use App\Models\Planet;

final class Records
{
	public static function alliance(Alliance $alliance): array
	{
		return [
			...$alliance->only(['id', 'name', 'tag', 'members_count']),
			'user' => Cell::user($alliance->user),
			'created_at' => Cell::value($alliance->created_at),
		];
	}

	public static function fleet(Fleet $fleet): array
	{
		$arrival = match ($fleet->mess) {
			1 => $fleet->end_date,
			3 => $fleet->end_stay,
			default => $fleet->start_date,
		};

		return [
			'id' => $fleet->id,
			'can_return' => $fleet->canBack(),
			'mission' => $fleet->mission->title(),
			'user' => Cell::user($fleet->user),
			'origin' => $fleet->splitStartPosition() . ' · ' . $fleet->start_type->title(),
			'destination' => $fleet->splitTargetPosition() . ' · ' . $fleet->end_type->title(),
			'ships' => [
				'text' => $fleet->entities->sum('count'),
				'tooltip' => $fleet->entities
					->map(fn($entity) => __('main.tech.' . $entity->id) . ': ' . $entity->count)
					->implode(PHP_EOL),
			],
			'resources' => implode(' / ', [
				$fleet->resource_metal,
				$fleet->resource_crystal,
				$fleet->resource_deuterium,
			]),
			'arrival' => Cell::value($arrival),
		];
	}

	public static function planet(Planet $planet): array
	{
		return [
			'id' => $planet->id,
			'name' => $planet->name,
			'portrait' => $planet->image ? '/assets/images/planeten/small/s_' . $planet->image . '.jpg' : null,
			'user' => Cell::user($planet->user),
			'coordinates' => $planet->galaxy . ':' . $planet->system . ':' . $planet->planet,
			'planet_type' => $planet->planet_type->title(),
			'created_at' => Cell::value($planet->created_at),
			'last_active' => Cell::value($planet->last_active),
			'last_update' => Cell::value($planet->last_update),
			'destroyed_at' => Cell::value($planet->destroyed_at),
		];
	}
}

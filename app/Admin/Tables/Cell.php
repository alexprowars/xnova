<?php

namespace App\Admin\Tables;

use App\Admin\Access;
use App\Engine\Enums\PlanetType;
use App\Models\Planet;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;

final class Cell
{
	public static function value(mixed $value): mixed
	{
		return match (true) {
			$value instanceof DateTimeInterface => $value->format('d.m.Y H:i:s'),
			$value instanceof BackedEnum => method_exists($value, 'title') ? $value->title() : $value->value,
			is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
			default => $value,
		};
	}

	public static function portrait(User $user): ?string
	{
		if (!in_array($user->sex, [1, 2], true) || $user->avatar < 1 || $user->avatar > 8) {
			return null;
		}

		return '/assets/images/faces/' . $user->sex . '/' . $user->avatar . 's.png';
	}

	public static function user(?User $user): ?array
	{
		if (!$user) {
			return null;
		}

		return [
			'text' => $user->username ?: '#' . $user->id,
			'portrait' => self::portrait($user),
			'url' => Access::allows(auth()->user(), 'users')
				? route('admin.users.edit', $user, false)
				: null,
			'id' => $user->id,
		];
	}

	public static function body(?Planet $planet): ?array
	{
		if (!$planet) {
			return null;
		}

		$resource = $planet->planet_type === PlanetType::MOON ? 'moons' : 'planets';

		return [
			'text' => $planet->name,
			'url' => Access::allows(auth()->user(), $resource)
				? route('admin.' . $resource . '.edit', $planet, false)
				: null,
			'id' => $planet->id,
		];
	}
}

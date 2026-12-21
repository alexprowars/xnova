<?php

namespace App\Admin\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PlanetRequest extends FormRequest
{
	public function rules(): array
	{
		$rules = [
			'name' => 'required|string|max:50',
			'user_id' => 'required|integer|exists:users,id,deleted_at,NULL',
			'galaxy' => 'required|integer|min:1|max:' . config('game.maxGalaxyInWorld'),
			'system' => 'required|integer|min:1|max:' . config('game.maxSystemInGalaxy'),
			'planet' => 'required|integer|min:1|max:' . config('game.maxPlanetInSystem'),
		];

		if ($this->routeIs('admin.moons.store')) {
			$rules['diameter'] = 'required|integer|between:1,20';
		}

		if ($this->routeIs('admin.*.store')) {
			return $rules;
		}

		return [
			...$rules,
			'metal' => 'required|numeric|min:0|max:2147483647',
			'crystal' => 'required|numeric|min:0|max:2147483647',
			'deuterium' => 'required|numeric|min:0|max:2147483647',
			'debris_metal' => 'required|integer|min:0|max:2147483647',
			'debris_crystal' => 'required|integer|min:0|max:2147483647',
			'field_max' => 'required|integer|between:0,65535',
			'diameter' => 'required|integer|between:1,65535',
			'temp_min' => 'required|integer|between:-1000,1000',
			'temp_max' => 'required|integer|between:-1000,1000|gte:temp_min',
		];
	}
}

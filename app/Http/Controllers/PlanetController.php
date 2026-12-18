<?php

namespace App\Http\Controllers;

use App\Engine\Enums\FleetDirection;
use App\Events\Engine\Galaxy\PlanetAbandoned;
use App\Events\Engine\Galaxy\PlanetRenamed;
use App\Exceptions\Exception;
use App\Models\Fleet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PlanetController extends Controller
{
	protected array $planetImages = [
		'trocken' => 20,
		'wuesten' => 4,
		'dschjungel' => 19,
		'normaltemp' => 15,
		'gas' => 16,
		'wasser' => 18,
		'eis' => 20,
	];

	public function delete(): void
	{
		if ($this->user->planet_id == $this->planet->id) {
			throw new Exception(__('main.overview_deletemessage_wrong'));
		}

		$fleetsQuery = Fleet::query()
			->where(fn(Builder $query) => $query->coordinates(FleetDirection::START, $this->planet->coordinates))
			->orWhere(fn(Builder $query) => $query->coordinates(FleetDirection::END, $this->planet->coordinates));

		if ($this->planet->moon) {
			$fleetsQuery
				->orWhere(fn(Builder $query) => $query->coordinates(FleetDirection::START, $this->planet->moon->coordinates))
				->orWhere(fn(Builder $query) => $query->coordinates(FleetDirection::END, $this->planet->moon->coordinates));
		}

		if ($fleetsQuery->exists()) {
			throw new Exception(__('main.overview_planet_delete_fleet_in_transit'));
		}

		$destroyedAt = now()->addDay();

		$this->planet->destroyed_at = $destroyedAt;
		$this->planet->user_id = null;
		$this->planet->update();

		$this->user->planet_current = $this->user->planet_id;
		$this->user->update();

		if ($this->planet->moon) {
			$this->planet->moon->update([
				'destroyed_at' => $destroyedAt,
				'user_id' => null,
			]);

			$this->planet->moon->queue()->delete();
		}

		$this->planet->queue()->delete();

		event(new PlanetAbandoned(
			$this->user->id,
			$this->planet->id,
			$this->planet->moon?->id,
			$destroyedAt,
		));
	}

	public function rename(Request $request)
	{
		$name = strip_tags(trim($request->post('name', '')));

		if (empty($name)) {
			throw new Exception(__('main.overview_planet_rename_prompt'));
		}

		if (!preg_match("/^[a-zA-Zа-яА-Я0-9_.,\-!?* ]+$/u", $name)) {
			throw new Exception(__('main.overview_planet_name_invalid_chars'));
		}

		if (mb_strlen($name) <= 1 || mb_strlen($name) >= 20) {
			throw new Exception(__('main.overview_planet_name_invalid_length'));
		}

		$previousName = $this->planet->name;
		$this->planet->name = $name;
		$this->planet->update();

		if ($previousName !== $name) {
			event(new PlanetRenamed($this->user->id, $this->planet->id, $previousName, $name));
		}

		return to_route('overview');
	}

	public function image(Request $request)
	{
		if ($this->user->credits < 1) {
			throw new Exception(__('main.overview_insufficient_credits'));
		}

		$image = (int) $request->post('image', 0);
		$type  = '';

		foreach ($this->planetImages as $t => $max) {
			if (str_contains($this->planet->image, $t)) {
				$type = $t;
			}
		}

		if ($image <= 0 || $image > $this->planetImages[$type]) {
			throw new Exception(__('main.overview_insufficient_cheat_skills'));
		}

		$this->planet->image = $type . 'planet' . ($image < 10 ? '0' : '') . $image;
		$this->planet->update();

		$this->user->credits--;
		$this->user->update();

		return to_route('overview');
	}
}

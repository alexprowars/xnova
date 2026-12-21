<?php

namespace App\Admin\Actions;

use App\Engine\Coordinates;
use App\Engine\Enums\FleetDirection;
use App\Engine\Enums\PlanetType;
use App\Models\Fleet;
use App\Models\Planet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManagePlanet
{
	public function update(Planet $planet, array $data): void
	{
		DB::transaction(function () use ($planet, $data) {
			$planet->refreshForUpdate();

			$oldUserId = $planet->user_id;

			$planet->fill($data);

			if ($planet->isDirty(['galaxy', 'system', 'planet', 'user_id'])) {
				$original = $planet->getOriginal();

				$this->ensureNoFleets(new Coordinates($original['galaxy'], $original['system'], $original['planet']));

				if ($planet->queue()->exists()) {
					throw ValidationException::withMessages([
						'planet' => __('admin.queue_not_empty'),
					]);
				}

				if ($planet->planet_type === PlanetType::MOON) {
					$this->relocateMoon($planet);
				} else {
					$this->relocatePlanet($planet);
				}
			}

			$planet->last_update = now();
			$planet->save();

			if ($oldUserId && $oldUserId != $planet->user_id) {
				$this->resetUserPlanet($oldUserId, [$planet->id, $planet->moon_id]);
			}

			User::query()->where('planet_id', $planet->id)->update($planet->only(['galaxy', 'system', 'planet']));

			Cache::forget('app::planetlist_' . $oldUserId);
			Cache::forget('app::planetlist_' . $planet->user_id);
		});
	}

	public function destroy(Planet $planet, bool $immediate): void
	{
		DB::transaction(function () use ($planet, $immediate) {
			$planet->refreshForUpdate();

			$this->ensureNoFleets(new Coordinates($planet->galaxy, $planet->system, $planet->planet));

			if (!$immediate && $planet->user?->planet_id === $planet->id) {
				throw ValidationException::withMessages([
					'planet' => __('main.overview_deletemessage_wrong'),
				]);
			}

			$userId = $planet->user_id;
			$ids = [$planet->id];

			if ($planet->moon) {
				$ids[] = $planet->moon->id;
			}

			foreach (Planet::query()->whereIn('id', $ids)->lockForUpdate()->get() as $body) {
				$body->queue()->delete();
				$body->update([
					'destroyed_at' => $immediate ? now() : now()->addDay(),
					'user_id' => null,
					'alliance_id' => null,
				]);

				if ($immediate) {
					Planet::query()
						->where('moon_id', $body->id)
						->update(['moon_id' => null]);
					$body->delete();
				}
			}

			if ($userId) {
				$this->resetUserPlanet($userId, $ids);
				Cache::forget('app::planetlist_' . $userId);
			}
		});
	}

	private function relocatePlanet(Planet $planet): void
	{
		$occupied = Planet::query()
			->where('galaxy', $planet->galaxy)
			->where('system', $planet->system)
			->where('planet', $planet->planet)
			->whereNotIn('id', array_filter([$planet->id, $planet->moon_id]))
			->exists();

		if ($occupied) {
			throw ValidationException::withMessages(['planet' => __('admin.occupied')]);
		}

		if ($planet->moon) {
			if ($planet->moon->queue()->exists()) {
				throw ValidationException::withMessages([
					'planet' => __('admin.queue_not_empty'),
				]);
			}

			$planet->moon->update($planet->only(['galaxy', 'system', 'planet', 'user_id']));
		}

		$planet->alliance_id = null;
	}

	private function ensureNoFleets(Coordinates $coordinates): void
	{
		if (
			Fleet::query()
				->where(fn(Builder $query) => $query->coordinates(FleetDirection::START, $coordinates))
				->orWhere(fn(Builder $query) => $query->coordinates(FleetDirection::END, $coordinates))
				->exists()
		) {
			throw ValidationException::withMessages([
				'planet' => __('main.overview_planet_delete_fleet_in_transit'),
			]);
		}
	}

	private function resetUserPlanet(int $userId, array $ids): void
	{
		$user = User::query()->lockForUpdate()->find($userId);

		if (!$user) {
			return;
		}

		if (in_array($user->planet_id, $ids, true)) {
			$replacement = $user
				->planets()
				->where('planet_type', PlanetType::PLANET)
				->whereNull('destroyed_at')
				->whereNotIn('id', array_filter($ids))
				->first();

			if ($replacement) {
				$user->setMainPlanet($replacement);
			} else {
				$user->update([
					'planet_id' => null,
					'planet_current' => null,
					'galaxy' => 0,
					'system' => 0,
					'planet' => 0,
				]);
			}
		} elseif (in_array($user->planet_current, $ids, true)) {
			$user->update(['planet_current' => $user->planet_id]);
		}
	}

	private function relocateMoon(Planet $planet): void
	{
		$parent = Planet::query()
			->where('planet_type', PlanetType::PLANET)
			->where('galaxy', $planet->galaxy)
			->where('system', $planet->system)
			->where('planet', $planet->planet)
			->whereNull('destroyed_at')
			->lockForUpdate()
			->first();

		if (
			!$parent ||
			$parent->user_id != $planet->user_id ||
			($parent->moon_id && $parent->moon_id !== $planet->id)
		) {
			throw ValidationException::withMessages(['planet' => __('admin.moon_parent_required')]);
		}

		Planet::query()
			->where('moon_id', $planet->id)
			->update(['moon_id' => null]);

		$parent->update(['moon_id' => $planet->id]);
	}
}

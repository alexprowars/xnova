<?php

namespace App\Engine\Fleet;

use App\Engine\Entity\Model\FleetEntityCollection;
use App\Engine\Enums\PlanetType;
use App\Events\Engine\Fleet\FleetHoldStarted;
use App\Events\Engine\Fleet\FleetLanded;
use App\Events\Engine\Fleet\FleetMissionEnded;
use App\Events\Engine\Fleet\FleetReturnStarted;
use App\Events\Engine\Fleet\ResourcesDelivered;
use App\Models;
use App\Models\Fleet;
use App\Models\Planet;
use Illuminate\Support\Facades\DB;

class FleetEngine
{
	public function __construct(public Fleet $fleet)
	{
	}

	public function killFleet(?int $fleetId = null): void
	{
		$fleet = Fleet::query()->find($fleetId ?? $this->fleet->id);

		if ($fleet?->delete()) {
			event(new FleetMissionEnded($fleet));
		}
	}

	public function restoreFleetToPlanet(bool $start = true, bool $fleet = true): void
	{
		if (empty($this->fleet->id)) {
			return;
		}

		if ($fleet) {
			if ($start && $this->fleet->start_type == PlanetType::MOON) {
				$checkFleet = Models\Planet::findByCoordinates($this->fleet->getOriginCoordinates());

				if ($checkFleet && $checkFleet->destroyed_at) {
					$this->fleet->start_type = PlanetType::PLANET;
				}
			} elseif ($this->fleet->end_type == PlanetType::MOON) {
				$checkFleet = Models\Planet::findByCoordinates($this->fleet->getDestinationCoordinates());

				if ($checkFleet && $checkFleet->destroyed_at) {
					$this->fleet->end_type = PlanetType::PLANET;
				}
			}
		}

		if ($start) {
			$target = $this->fleet->getOriginCoordinates();
		} else {
			$target = $this->fleet->getDestinationCoordinates();
		}

		$targetPlanet = Planet::findByCoordinates($target);

		if ($targetPlanet && $targetPlanet->user) {
			$targetPlanet->getProduction()->update();

			$landedUnits = [];

			if ($fleet) {
				foreach ($this->fleet->entities as $entity) {
					if ($entity->count > 0) {
						$targetPlanet->updateAmount($entity->id, $entity->count, true);
						$landedUnits[$entity->id] = $entity->count;
					}
				}
			}

			$targetPlanet->metal += $this->fleet->resource_metal;
			$targetPlanet->crystal += $this->fleet->resource_crystal;
			$targetPlanet->deuterium += $this->fleet->resource_deuterium;

			$targetPlanet->update();

			if (!empty($landedUnits)) {
				event(new FleetLanded(
					$this->fleet->user_id,
					$this->fleet->id,
					$targetPlanet->id,
					$start,
					$landedUnits,
				));
			}

			if ($this->fleet->getCargo() > 0) {
				event(new ResourcesDelivered(
					$targetPlanet->user_id,
					$targetPlanet->id,
					$this->fleet->id,
					$this->fleet->user_id,
					$this->fleet->resource_metal,
					$this->fleet->resource_crystal,
					$this->fleet->resource_deuterium,
				));
			}
		}
	}

	public function stayFleet(array $attributes = []): void
	{
		$this->fleet->mess = 3;
		$this->fleet->updated_at = $this->fleet->end_stay;

		$this->fleet->update($attributes);

		event(new FleetHoldStarted($this->fleet));
	}

	public function returnAfterBattle(FleetEntityCollection $units, int $winner, array $loot = []): void
	{
		$attributes = [
			'entities' => $units,
			'won' => $winner,
			'updated_at' => DB::raw('end_date'),
			'mess' => 1,
			'assault_id' => null,
		];

		if (!empty($loot)) {
			$attributes['resource_metal'] = DB::raw('resource_metal + ' . (int) $loot['metal']);
			$attributes['resource_crystal'] = DB::raw('resource_crystal + ' . (int) $loot['crystal']);
			$attributes['resource_deuterium'] = DB::raw('resource_deuterium + ' . (int) $loot['deuterium']);
		}

		if (Fleet::query()->whereKey($this->fleet->id)->update($attributes)) {
			event(new FleetReturnStarted($this->fleet));
		}
	}

	public function return(array $attributes = []): void
	{
		$this->fleet->mess = 1;
		$this->fleet->updated_at = $this->fleet->end_date;
		$this->fleet->update($attributes);

		$this->fleet->assault?->delete();

		event(new FleetReturnStarted($this->fleet));
	}
}

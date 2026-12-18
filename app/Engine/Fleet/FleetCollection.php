<?php

namespace App\Engine\Fleet;

use App\Engine\Coordinates;
use App\Engine\Entity\Ship;
use App\Engine\Game;
use App\Exceptions\Exception;
use App\Models\Planet;
use Illuminate\Support\Collection;

/**
 * @extends Collection<int, Ship>
 */
class FleetCollection extends Collection
{
	public static function createFromArray(array $items, Planet $planet): self
	{
		$map = [];

		foreach ($items as $item => $count) {
			$map[] = Ship::createEntity($item, $count, $planet);
		}

		return (new self($map));
	}

	public function getSpeed(): int
	{
		return (int) $this->map(fn(Ship $item): int => $item->getSpeed())->min();
	}

	public function getDistance(Coordinates $origin, Coordinates $destination): int
	{
		$abs = abs($origin->getGalaxy() - $destination->getGalaxy());

		if ($abs != 0) {
			return $abs * 20000;
		}

		$abs = abs($origin->getSystem() - $destination->getSystem());

		if ($abs != 0) {
			return $abs * 95 + 2700;
		}

		$abs = abs($origin->getPlanet() - $destination->getPlanet());

		if ($abs != 0) {
			return $abs * 5 + 1000;
		}

		return 5;
	}

	public function calculateFlight(Coordinates $origin, Coordinates $target, int $speed): Flight
	{
		$shipSpeeds = [];

		foreach ($this->items as $key => $ship) {
			$shipSpeeds[$key] = $ship->getSpeed();
		}

		$fleetSpeed = empty($shipSpeeds) ? 0 : min($shipSpeeds);

		if ($fleetSpeed <= 0) {
			throw new Exception(__('fleet.immobile_ships'));
		}

		$distance = $this->getDistance($origin, $target);
		$duration = $this->getDuration($speed, $distance, $fleetSpeed);
		$fuel = $this->getConsumption($duration, $distance, $shipSpeeds);

		return new Flight($distance, $fleetSpeed, $duration, $fuel, $this->getStorage() - $fuel);
	}

	public function getDuration(int $speed, int $distance, ?int $fleetSpeed = null): int
	{
		$fleetSpeed ??= $this->getSpeed();

		return (int) round(((35000 / $speed) * sqrt($distance * 10 / $fleetSpeed) + 10) / Game::getSpeed('fleet'));
	}

	public function getConsumption(int $duration, int $distance, array $shipSpeeds = []): int
	{
		$duration = max($duration, 2);
		$gameSpeed = Game::getSpeed('fleet');
		$consumption = 0;

		foreach ($this->items as $key => $ship) {
			if ($ship->getLevel() <= 0) {
				continue;
			}

			$shipSpeed = $shipSpeeds[$key] ?? $ship->getSpeed();
			$speed = 35000 / ($duration * $gameSpeed - 10) * sqrt($distance * 10 / $shipSpeed);
			$consumption += $ship->getConsumption() * $ship->getLevel() * $distance / 35000 * (($speed / 10 + 1) ** 2);
		}

		return max((int) round($consumption), 1);
	}

	public function getStorage(): int
	{
		return (int) $this->reduce(fn(int $total, Ship $item) => $total + ($item->getStorage() * $item->getLevel()), 0);
	}

	public function getStayConsumption(): int
	{
		return (int) $this->reduce(fn(int $total, Ship $item) => $total + ($item->getStayConsumption() * $item->getLevel()), 0);
	}
}

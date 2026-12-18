<?php

namespace App\Engine\Ai\Fleet;

use App\Engine\Ai\Economy\ResourceValue;
use App\Engine\Entity\Ship;
use App\Engine\Enums\ItemType;
use App\Engine\Objects\ObjectsFactory;
use App\Engine\Objects\ShipObject;
use App\Facades\Vars;
use App\Models\Planet;

class FleetComposition
{
	private array $unitValues = [];
	private array $speeds = [];
	private array $capacities = [];

	public function __construct(private Planet $planet)
	{
	}

	/** @return array<int, int> */
	public function available(bool $combatOnly = false): array
	{
		$ships = [];

		foreach (Vars::getObjectsByType(ItemType::FLEET) as $object) {
			$id = $object->getId();

			if (!$object instanceof ShipObject || $object->getSpeed() <= 0
				|| ($combatOnly && in_array($id, [208, 209, 210, 216], true))) {
				continue;
			}

			$count = $this->planet->getLevel($id);

			if ($count > 0) {
				$ships[$id] = $count;
			}
		}

		return $ships;
	}

	/** @return list<array<int, int>> */
	public function raids(array $report, ?array $available = null): array
	{
		$available ??= $this->available(true);
		$combat = array_diff_key($available, [202 => true, 203 => true]);
		$loot = array_sum(array_intersect_key($report['resources'], ResourceValue::WEIGHTS)) / 2;
		$variants = [];
		$defenderValue = $this->unitValue($report['units']);
		$combatValue = $this->unitValue($combat);

		$fraction = min(1.0, max(0.01, $defenderValue * (float) config('ai.combat_margin', 1.15) / max(1, $combatValue)));

		// Ограниченный набор составов: никаких переборов комбинаций кораблей.
		foreach ([$defenderValue > 0 ? $fraction : 0, min(1.0, $fraction * 2), 1.0] as $fraction) {
			$ships = $fraction > 0 ? array_map(fn(int $count) => max(1, (int) ceil($count * $fraction)), $combat) : [];
			$ships = $this->withCargo($ships, $available, $loot);

			if (!empty($ships)) {
				$variants[json_encode($ships, JSON_THROW_ON_ERROR)] = $ships;
			}
		}

		if (!empty($combat)) {
			foreach ($combat as $id => $count) {
				$this->speeds[$id] ??= Ship::createEntity($id, 1, $this->planet)->getSpeed();
			}

			$speeds = array_intersect_key($this->speeds, $combat);
			$minimumSpeed = max($speeds) * 0.75;
			$fast = array_intersect_key($combat, array_filter($speeds, fn(int $speed) => $speed >= $minimumSpeed));
			$fast = $this->withCargo($fast, $available, $loot);
			$variants[json_encode($fast, JSON_THROW_ON_ERROR)] = $fast;
		}

		return array_values($variants);
	}

	private function unitValue(array $units): float
	{
		$total = 0.0;

		foreach ($units as $id => $count) {
			$this->unitValues[$id] ??= ResourceValue::sum(ObjectsFactory::get($id)->getPrice());
			$total += $this->unitValues[$id] * $count;
		}

		return $total;
	}

	private function capacity(int $id): int
	{
		return $this->capacities[$id] ??= Ship::createEntity($id, 1, $this->planet)->getStorage();
	}

	private function withCargo(array $ships, array $available, float $loot): array
	{
		$capacity = 0;
		$requiredCapacity = $loot * 1.05;

		foreach ($ships as $id => $count) {
			$capacity += $this->capacity($id) * $count;
		}

		foreach ([203, 202] as $id) {
			if ($capacity >= $requiredCapacity) {
				break;
			}

			if (($available[$id] ?? 0) <= 0) {
				continue;
			}

			$storage = $this->capacity($id);
			$needed = (int) ceil(($requiredCapacity - $capacity) / max(1, $storage));
			$ships[$id] = min($available[$id], $needed);
			$capacity += $storage * $ships[$id];
		}

		ksort($ships);

		return $ships;
	}
}

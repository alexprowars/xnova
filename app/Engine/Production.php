<?php

namespace App\Engine;

use App\Engine\Enums\ItemType;
use App\Engine\Enums\PlanetType;
use App\Engine\Enums\Resources as ResourcesEnum;
use App\Facades\Vars;
use App\Models\Planet;
use App\Models\User;
use Carbon\CarbonImmutable;

class Production
{
	protected ?Resources $basic = null;
	protected ?Resources $storage = null;
	protected ?Resources $production = null;

	public function __construct(protected Planet $planet, protected ?CarbonImmutable $updateTime = null)
	{
		if (!$this->updateTime) {
			$this->updateTime = now()->toImmutable()->startOfSecond();
		}

		$this->calculate();
	}

	protected function calculate(): void
	{
		if (!$this->planet->user instanceof User) {
			return;
		}

		if ($this->updateTime->lessThan($this->planet->last_update)) {
			return;
		}

		$this->planet->last_update ??= now();
		$this->updatePlanetResources();
		$this->planet->last_update = $this->updateTime;

		if (!app()->runningInConsole()) {
			$this->planet->last_active = $this->planet->last_update;
		}
	}

	public function reset(): void
	{
		$this->updateTime = now()->toImmutable()->startOfSecond();
		$this->basic = null;
		$this->storage = null;
		$this->production = null;

		$this->calculate();
	}

	public function update(bool $simulation = false): void
	{
		if (!$simulation) {
			$this->planet->update();
		}

		$this->planet->planet_updated = true;
	}

	public function getProductionFactor(): float
	{
		if ($this->planet->energy == 0) {
			return 0;
		} elseif ($this->planet->energy >= $this->planet->energy_used) {
			return 100;
		}

		$factor = round(($this->planet->energy / $this->planet->energy_used) * 100, 1);

		return min(max($factor, 0), 100);
	}

	public function getStorageCapacity(): Resources
	{
		if ($this->storage) {
			return $this->storage;
		}

		$resources = [];

		foreach (Vars::getResources() as $res) {
			$resources[$res] = floor((config('game.baseStorageSize', 0) + floor(50000 * round(1.6 ** $this->planet->getLevel($res . '_store')))) * $this->planet->user->bonus('storage'));
		}

		$this->storage = new Resources($resources);

		return $this->storage;
	}

	public function getBasicProduction(): Resources
	{
		if ($this->basic) {
			return $this->basic;
		}

		$resources = [];

		foreach (Vars::getResources() as $res) {
			if (!$this->planet->user->isVacation() && !in_array($this->planet->planet_type, [PlanetType::MOON, PlanetType::MILITARY_BASE])) {
				$resources[$res] = config('game.' . $res . '_basic_income', 0) * Game::getSpeed('mine');
			} else {
				$resources[$res] = 0;
			}
		}

		$this->basic = new Resources($resources);

		return $this->basic;
	}

	/**
	 * @return array<int, Resources>
	 */
	public function getEnitityProductions(): array
	{
		if (in_array($this->planet->planet_type, [PlanetType::MOON, PlanetType::MILITARY_BASE])) {
			return [];
		}

		$result = [];

		$objects = Vars::getObjectsByType([ItemType::BUILDING, ItemType::FLEET]);

		foreach ($objects as $object) {
			$entity = $this->planet->getEntityUnit($object->getId());

			if (!$entity || $entity->getLevel() <= 0) {
				continue;
			}

			$factor = null;

			if ($object->getId() == 12 && !$this->planet->hasReactorFuel()) {
				$factor = 0;
			}

			$production = $entity->getProduction($factor);

			if (!$production) {
				continue;
			}

			$result[$object->getId()] = $production;
		}

		return $result;
	}

	public function getResourceProduction(): Resources
	{
		if ($this->production) {
			return $this->production;
		}

		$this->planet->energy_used = 0;
		$this->planet->energy = 0;

		$resources = new Resources();

		if ($this->planet->user->isVacation()) {
			return $resources;
		}

		$productions = $this->getEnitityProductions();

		foreach ($productions as $entityId => $production) {
			$resources->add($production);

			if ($entityId < 4) {
				$this->planet->energy_used += (int) abs($production->get(ResourcesEnum::ENERGY));
			} else {
				$this->planet->energy += (int) $production->get(ResourcesEnum::ENERGY);
			}
		}

		$resources->multiply($this->getProductionFactor() / 100, [ResourcesEnum::ENERGY]);
		$resources->add($this->getBasicProduction());

		$this->production = $resources;

		return $this->production;
	}

	protected function updatePlanetResources(): void
	{
		$time = $this->planet->last_update->diffInSeconds($this->updateTime);

		if ($time < 0) {
			return;
		}

		$resourceProduction = $this->getResourceProduction();
		$storageCapacity = $this->getStorageCapacity();
		$storageCapacity->set(ResourcesEnum::ENERGY, $this->planet->energy);

		foreach (Vars::getResources() as $res) {
			$resourceChange = $time * ($resourceProduction->get($res) / 3600);

			if ($resourceChange < 0) {
				$this->planet->{$res} = max(0, $this->planet->{$res} + $resourceChange);
			} elseif ($this->planet->{$res} < $storageCapacity->get($res)) {
				$this->planet->{$res} = max(0, min($this->planet->{$res} + $resourceChange, $storageCapacity->get($res)));
			}
		}
	}
}

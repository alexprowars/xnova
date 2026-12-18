<?php

namespace App\Http\Controllers;

use App\Engine\Enums\ItemType;
use App\Engine\Enums\PlanetType;
use App\Engine\Enums\Resources;
use App\Engine\Objects\BaseObject;
use App\Events\Engine\Economy\ResourcesPurchased;
use App\Exceptions\Exception;
use App\Facades\Vars;
use App\Factories\PlanetServiceFactory;
use App\Models\LogsCredit;
use App\Support\ToastType;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ResourcesController extends Controller
{
	public function index()
	{
		$result = [];
		$result['resources'] = Vars::getResources();

		$productionLevel = $this->planet->getProduction()
			->getProductionFactor();

		$result['buy_form'] = [
			'time' => max(0, (int) now()->diffInSeconds($this->planet->merchand)),
		] + $this->getBuyResourcesAmount();

		$result['bonus_h'] = (int) round(($this->user->bonus('storage') - 1) * 100);
		$result['items'] = [];

		$productions = $this->planet->getProduction()->getEnitityProductions();

		foreach ($productions as $entityId => $production) {
			$entity = $this->planet->getEntity($entityId);

			$production->multiply($productionLevel / 100, [Resources::ENERGY]);

			$item = [
				'id' => $entityId,
				'code' => Vars::getName($entityId),
				'factor' => $entity->getFactor(),
				'level' => $entity->amount,
				'bonus' => 0,
			];

			if ($entityId == 4 || $entityId == 12) {
				$item['bonus'] += $this->user->bonus('energy');
				$item['bonus'] += ($this->user->getTechLevel('energy') * 2) / 100;
			} elseif ($entityId == 212) {
				$item['bonus'] += $this->user->bonus('solar');
			} elseif ($entityId == 1) {
				$item['bonus'] += $this->user->bonus('metal');
			} elseif ($entityId == 2) {
				$item['bonus'] += $this->user->bonus('crystal');
			} elseif ($entityId == 3) {
				$item['bonus'] += $this->user->bonus('deuterium');
			}

			$item['bonus'] = (int) (($item['bonus'] - 1) * 100);
			$item['resources'] = $production->toArray();
			$item['resources']['energy'] = $production->get(Resources::ENERGY);

			$result['items'][] = $item;
		}

		$result['production_level'] = $productionLevel;

		return Inertia::render('Resources', $result);
	}

	public function buy(): void
	{
		$resources = DB::transaction(function () {
			$this->user->refreshForUpdate();
			$this->planet->refreshForUpdate();

			if (!$this->planet->id || $this->planet->planet_type != PlanetType::PLANET) {
				throw new Exception(__('main.resources_purchase_unavailable'));
			}

			if ($this->user->credits < 10) {
				throw new Exception(__('main.resources_credits_required', ['amount' => 10 - $this->user->credits]));
			}

			if ($this->planet->merchand?->isFuture()) {
				throw new Exception(__('main.resources_purchase_cooldown'));
			}

			$this->planet->merchand = now()->addDays(2);

			$resources = $this->getBuyResourcesAmount();

			foreach (Vars::getResources() as $res) {
				$this->planet->{$res} += $resources[$res];
			}

			$this->planet->update();

			$this->user->credits -= 10;
			$this->user->update();

			LogsCredit::create([
				'user_id' => $this->user->id,
				'amount' => 10 * (-1),
				'type' => 2,
			]);

			event(new ResourcesPurchased($this->user->id, $this->planet->id, $resources, 10));

			return $resources;
		});

		toast(ToastType::SUCCESS, __('main.resources_purchase_success', $resources));
	}

	public function shutdown(Request $request): void
	{
		$production = $request->post('active', 'Y') == 'Y' ? 10 : 0;

		foreach ($this->user->planets as $planet) {
			$planet->setRelation('user', $this->user);
			$planet->getProduction()->update();
		}

		$producerIds = collect(Vars::getObjectsByType([ItemType::BUILDING, ItemType::FLEET]))
			->filter(fn(BaseObject $object) => $object->getProduction() !== null)
			->map(fn(BaseObject $object) => $object->getId());

		$factory = resolve(PlanetServiceFactory::class);

		foreach ($this->user->planets as $planet) {
			$entityIds = $planet->entities->whereIn('entity_id', $producerIds)->pluck('entity_id');

			$factory->make($planet)->setProductionFactors(array_fill_keys($entityIds->all(), $production));
		}
	}

	public function state(Request $request): void
	{
		$state = Arr::wrap($request->post('state', []));
		$factors = [];

		foreach ($state as $entityId => $value) {
			if (empty($entityId)) {
				continue;
			}

			if (!Vars::getItemObject($entityId)?->getProduction()) {
				continue;
			}

			$factors[$entityId] = max(0, min(10, (int) $value));
		}

		resolve(PlanetServiceFactory::class)->make($this->planet)->setProductionFactors($factors);
	}

	protected function getBuyResourcesAmount(): array
	{
		if ($this->planet->user->isVacation()) {
			return [];
		}

		if ($this->planet->planet_type != PlanetType::PLANET) {
			return [];
		}

		$resources = new \App\Engine\Resources();
		$resources->add($this->planet->getProduction()->getBasicProduction());

		foreach (Vars::getItemsByType([ItemType::BUILDING, ItemType::FLEET]) as $itemId) {
			$entity = $this->planet->getEntityUnit($itemId);

			if (!$entity || $entity->getLevel() <= 0) {
				continue;
			}

			$resources->add($entity->getProduction(10));
		}

		$result = [];

		foreach (Vars::getResources() as $res) {
			$result[$res] = max(0, $resources->get($res) * 8);
		}

		return $result;
	}
}

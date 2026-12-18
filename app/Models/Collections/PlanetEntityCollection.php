<?php

namespace App\Models\Collections;

use App\Engine\Objects\BaseObject;
use App\Models\PlanetEntity;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends Collection<int, PlanetEntity>
 */
class PlanetEntityCollection extends Collection
{
	private array $indexedItems = [];
	private array $byEntityId = [];

	public function getByEntityId(BaseObject $object): ?PlanetEntity
	{
		if ($this->indexedItems !== $this->items) {
			$this->byEntityId = [];

			foreach ($this->items as $entity) {
				$this->byEntityId[$entity->entity_id] ??= $entity;
			}

			$this->indexedItems = $this->items;
		}

		return $this->byEntityId[$object->getId()] ?? null;
	}
}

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
	public function getByEntityId(BaseObject $object): ?PlanetEntity
	{
		$id = $object->getId();

		foreach ($this->items as $entity) {
			if ($entity->entity_id == $id) {
				return $entity;
			}
		}

		return null;
	}
}

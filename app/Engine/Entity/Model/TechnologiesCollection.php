<?php

namespace App\Engine\Entity\Model;

use Illuminate\Support\Collection;

/**
 * @extends Collection<int, TechnologiesEntity>
 */
class TechnologiesCollection extends Collection
{
	public function getByEntityId(int $id): TechnologiesEntity
	{
		foreach ($this->items as $entity) {
			if ($entity->id === $id) {
				return $entity;
			}
		}

		$entity = TechnologiesEntity::create($id);
		$this->add($entity);

		return $entity;
	}
}

<?php

namespace App\Engine\Entity\Model;

use Illuminate\Support\Collection;

/**
 * @extends Collection<int, TechnologiesEntity>
 */
class TechnologiesCollection extends Collection
{
	private array $indexedItems = [];
	private array $byId = [];

	public function getByEntityId(int $id): TechnologiesEntity
	{
		if ($this->indexedItems !== $this->items) {
			$this->byId = [];

			foreach ($this->items as $entity) {
				$this->byId[$entity->id] ??= $entity;
			}

			$this->indexedItems = $this->items;
		}

		if (!isset($this->byId[$id])) {
			$this->byId[$id] = TechnologiesEntity::create($id);
			$this->add($this->byId[$id]);
			$this->indexedItems = $this->items;
		}

		return $this->byId[$id];
	}
}

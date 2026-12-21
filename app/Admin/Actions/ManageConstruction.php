<?php

namespace App\Admin\Actions;

use App\Engine\Enums\QueueType;
use App\Engine\Objects\BuildingObject;
use App\Engine\QueueManager;
use App\Facades\Vars;
use App\Models\Planet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageConstruction
{
	public function setLevel(Planet $planet, int $entity, int $level): void
	{
		$object = Vars::getItemObject($entity);

		abort_unless($object instanceof BuildingObject && $object->hasAllowedBuild($planet->planet_type), 404);

		DB::transaction(function () use ($planet, $entity, $level) {
			$planet->refreshForUpdate();
			$planet->updateAmount($entity, $level);
			$planet->checkUsedFields();

			if ($planet->user) {
				QueueManager::recalculateForUser($planet->user);
			}
		});
	}

	public function processQueue(Planet $planet, int $queue, string $action): void
	{
		DB::transaction(function () use ($planet, $queue, $action) {
			$planet->refreshForUpdate();

			$item = $planet->queue()
				->where('type', QueueType::BUILDING)
				->lockForUpdate()
				->findOrFail($queue);

			$manager = new QueueManager($planet);
			$manager->loadQueue(true);

			if ($action === 'delete') {
				$manager->delete(Vars::getItemObject($item->object_id), $item->id);
			} else {
				$first = $planet->queue()
					->where('type', QueueType::BUILDING)
					->orderBy('id')
					->first();

				if ($first?->id !== $item->id) {
					throw ValidationException::withMessages([
						'queue' => __('admin.first_queue_only'),
					]);
				}

				$manager->nextBuildingQueue();

				$item->refresh();

				if (!$item->date) {
					throw ValidationException::withMessages([
						'queue' => __('admin.queue_not_started'),
					]);
				}

				$item->update([
					'date' => now()->subSeconds($item->getTime() + 1),
					'date_end' => now(),
				]);

				$manager->update();
			}

			$planet->checkUsedFields();
		});
	}
}

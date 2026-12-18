<?php

namespace App\Listeners;

use App\Events\Engine\Fleet\FleetDispatched;
use App\Models\UserQuest;

class AdvanceFleetQuest
{
	public function handle(FleetDispatched $event): void
	{
		$quests = require resource_path('engine/quests.php');
		$questIds = [];

		foreach ($quests as $id => $quest) {
			if (($quest['task']['fleet_mission'] ?? null) === $event->mission) {
				$questIds[] = $id;
			}
		}

		if (empty($questIds)) {
			return;
		}

		UserQuest::query()
			->where('user_id', $event->userId)
			->whereIn('quest_id', $questIds)
			->where('finish', false)
			->where('stage', 0)
			->update(['stage' => 1]);
	}
}

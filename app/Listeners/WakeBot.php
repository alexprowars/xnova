<?php

namespace App\Listeners;

use App\Events\Engine\Fleet\EspionageReportReceived;
use App\Events\Engine\Fleet\FleetMissionEnded;
use App\Events\Engine\Fleet\ResourcesDelivered;
use App\Events\Engine\Production\ProductionCompleted;
use App\Models\Ai;

class WakeBot
{
	public function handle(
		ProductionCompleted|FleetMissionEnded|ResourcesDelivered|EspionageReportReceived $event,
	): void
	{
		Ai::query()
			->where('user_id', $event->userId)
			->where('active', true)
			->whereNull('wake_at')
			->toBase()
			->update(['wake_at' => now()]);
	}
}

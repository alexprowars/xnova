<?php

namespace App\Listeners;

use App\Engine\Ai\Runtime\TurnSignals;
use App\Events\Engine\Fleet\EspionageReportReceived;
use App\Events\Engine\Fleet\FleetLanded;
use App\Events\Engine\Fleet\FleetMissionEnded;
use App\Events\Engine\Fleet\ResourcesDelivered;
use App\Events\Engine\Production\ProductionCompleted;
use App\Models\Ai;
use Throwable;

class WakeBot
{
	public function handle(
		ProductionCompleted|FleetLanded|FleetMissionEnded|ResourcesDelivered|EspionageReportReceived $event,
	): void
	{
		if (!TurnSignals::record($event)) {
			return;
		}

		try {
			$scheduled = Ai::query()
				->where('user_id', $event->userId)
				->where('active', true)
				->whereNull('wake_at')
				->toBase()
				->update(['wake_at' => now()]);
		} catch (Throwable $exception) {
			TurnSignals::consume($event->userId);

			throw $exception;
		}

		if (!$scheduled) {
			TurnSignals::consume($event->userId);
		}
	}
}

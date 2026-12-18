<?php

namespace App\Listeners;

use App\Engine\Ai\Combat\ThreatSchedule;
use App\Events\Engine\Fleet\FleetArrivalRescheduled;
use App\Events\Engine\Fleet\FleetDispatched;
use App\Events\Engine\Fleet\FleetMissionEnded;
use App\Events\Engine\Fleet\FleetReturnStarted;

class UpdateBotThreats
{
	public function __construct(private ThreatSchedule $schedule)
	{
	}

	public function handleFlight(FleetDispatched|FleetArrivalRescheduled $event): void
	{
		$this->schedule->track($event);
	}

	public function handleDeparture(FleetReturnStarted|FleetMissionEnded $event): void
	{
		$this->schedule->remove($event);
	}
}

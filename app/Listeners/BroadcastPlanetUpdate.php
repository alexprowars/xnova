<?php

namespace App\Listeners;

use App\Events\Engine\Production\ProductionCompleted;
use App\Events\PlanetEntityUpdated;

class BroadcastPlanetUpdate
{
	public function handle(ProductionCompleted $event): void
	{
		event(new PlanetEntityUpdated($event->userId, $event->planetId));
	}
}

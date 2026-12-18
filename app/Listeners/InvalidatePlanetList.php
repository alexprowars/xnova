<?php

namespace App\Listeners;

use App\Events\Engine\Combat\MoonDestructionAttemptResolved;
use App\Events\Engine\Galaxy\MoonCreated;
use App\Events\Engine\Galaxy\PlanetAbandoned;
use App\Events\Engine\Galaxy\PlanetCreated;
use App\Events\Engine\Galaxy\PlanetRenamed;
use Illuminate\Support\Facades\Cache;

class InvalidatePlanetList
{
	public function handle(PlanetCreated|MoonCreated|PlanetAbandoned|PlanetRenamed $event): void
	{
		Cache::forget('app::planetlist_' . $event->userId);
	}

	public function handleMoonAttack(MoonDestructionAttemptResolved $event): void
	{
		if ($event->moonDestroyed) {
			Cache::forget('app::planetlist_' . $event->moonOwnerId);
		}
	}
}

<?php

namespace App\Listeners;

use App\Engine\Ai\World\DebrisMap;
use App\Events\Engine\Fleet\DebrisCollected;
use App\Events\Engine\Galaxy\DebrisAdded;

class InvalidateDebrisMap
{
	public function handle(DebrisAdded|DebrisCollected $event): void
	{
		new DebrisMap()->invalidate($event->galaxy, $event->system);
	}
}

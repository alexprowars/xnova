<?php

namespace App\Events\Engine\Fleet;

use App\Events\Engine\GameEvent;

final readonly class DebrisCollected implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $fleetId,
		public int $planetId,
		public int $metal,
		public int $crystal,
	)
	{
	}
}

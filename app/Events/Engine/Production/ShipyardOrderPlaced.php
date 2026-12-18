<?php

namespace App\Events\Engine\Production;

use App\Events\Engine\GameEvent;

final readonly class ShipyardOrderPlaced implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public int $queueId,
		public int $unitId,
		public int $quantity,
	)
	{
	}
}

<?php

namespace App\Events\Engine\Fleet;

use App\Events\Engine\GameEvent;

final readonly class ResourcesDelivered implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public int $fleetId,
		public int $senderId,
		public int $metal,
		public int $crystal,
		public int $deuterium,
	)
	{
	}
}

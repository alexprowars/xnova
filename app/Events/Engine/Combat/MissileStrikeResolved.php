<?php

namespace App\Events\Engine\Combat;

use App\Events\Engine\GameEvent;

final readonly class MissileStrikeResolved implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $fleetId,
		public int $planetId,
		public int $missiles,
		public int $intercepted,
		public array $destroyedUnits,
	)
	{
	}
}

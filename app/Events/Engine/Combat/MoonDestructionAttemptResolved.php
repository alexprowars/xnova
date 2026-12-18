<?php

namespace App\Events\Engine\Combat;

use App\Events\Engine\GameEvent;

final readonly class MoonDestructionAttemptResolved implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $fleetId,
		public int $moonId,
		public int $moonOwnerId,
		public bool $moonDestroyed,
		public bool $fleetDestroyed,
	)
	{
	}
}

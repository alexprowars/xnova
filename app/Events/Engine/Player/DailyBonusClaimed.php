<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;

final readonly class DailyBonusClaimed implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public int $streak,
		public int|float $amountPerResource,
		public int $credits,
	)
	{
	}
}

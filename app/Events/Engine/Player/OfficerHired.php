<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;

final readonly class OfficerHired implements GameEvent
{
	public function __construct(
		public int $userId,
		public string $officer,
		public int $days,
		public int $creditsSpent,
	)
	{
	}
}

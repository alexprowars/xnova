<?php

namespace App\Events\Engine\Galaxy;

use App\Events\Engine\GameEvent;

final readonly class MoonCreated implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $moonId,
		public int $planetId,
	)
	{
	}
}

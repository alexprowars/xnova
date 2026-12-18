<?php

namespace App\Events\Engine\Galaxy;

use App\Events\Engine\GameEvent;

final readonly class DebrisAdded implements GameEvent
{
	public function __construct(
		public int $planetId,
		public int $galaxy,
		public int $system,
		public int|float $metal,
		public int|float $crystal,
	)
	{
	}
}

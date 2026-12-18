<?php

namespace App\Events\Engine\Galaxy;

use App\Events\Engine\GameEvent;

final readonly class PlanetRenamed implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public string $previousName,
		public string $name,
	)
	{
	}
}

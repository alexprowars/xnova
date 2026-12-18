<?php

namespace App\Events\Engine\Galaxy;

use App\Engine\Enums\PlanetType;
use App\Events\Engine\GameEvent;

final readonly class PlanetRemoved implements GameEvent
{
	public function __construct(
		public int $planetId,
		public PlanetType $type,
		public ?int $userId,
	)
	{
	}
}

<?php

namespace App\Events\Engine\Galaxy;

use App\Events\Engine\GameEvent;
use Carbon\CarbonImmutable;

final readonly class PlanetAbandoned implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public ?int $moonId,
		public CarbonImmutable $destroyedAt,
	)
	{
	}
}

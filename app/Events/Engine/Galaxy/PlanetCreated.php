<?php

namespace App\Events\Engine\Galaxy;

use App\Engine\Enums\PlanetType;
use App\Events\Engine\GameEvent;

final readonly class PlanetCreated implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public PlanetType $type,
		public array $coordinates,
		public bool $isHomeworld,
	)
	{
	}
}

<?php

namespace App\Events\Engine\Fleet;

use App\Events\Engine\GameEvent;

final readonly class JumpGateUsed implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $originId,
		public int $destinationId,
		public array $units,
	)
	{
	}
}

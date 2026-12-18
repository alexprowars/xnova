<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;
use Carbon\CarbonImmutable;

final readonly class InactivePlayerDeletionScheduled implements GameEvent
{
	public function __construct(
		public int $userId,
		public CarbonImmutable $deleteAt,
	)
	{
	}
}

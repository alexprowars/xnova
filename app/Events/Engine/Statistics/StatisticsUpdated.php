<?php

namespace App\Events\Engine\Statistics;

use App\Events\Engine\GameEvent;

final readonly class StatisticsUpdated implements GameEvent
{
	public function __construct(
		public int $updatedAt,
		public int $activeUsers,
		public int $activeAlliances,
	)
	{
	}
}

<?php

namespace App\Events\Engine\Bot;

use App\Events\Engine\GameEvent;
use Carbon\CarbonImmutable;

final readonly class BotTurnCompleted implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $botId,
		public CarbonImmutable $nextRunAt,
		public bool $woken,
	)
	{
	}
}

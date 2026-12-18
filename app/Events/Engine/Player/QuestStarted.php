<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;

final readonly class QuestStarted implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $questId,
	)
	{
	}
}

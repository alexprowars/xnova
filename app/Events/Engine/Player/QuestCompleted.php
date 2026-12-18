<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;

final readonly class QuestCompleted implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $questId,
		public int $planetId,
	)
	{
	}
}

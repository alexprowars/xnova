<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;

final readonly class PlayerRegistered implements GameEvent
{
	public function __construct(
		public int $userId,
	)
	{
	}
}

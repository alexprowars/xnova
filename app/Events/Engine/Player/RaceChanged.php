<?php

namespace App\Events\Engine\Player;

use App\Events\Engine\GameEvent;

final readonly class RaceChanged implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $previousRace,
		public int $race,
	)
	{
	}
}

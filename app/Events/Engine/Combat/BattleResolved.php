<?php

namespace App\Events\Engine\Combat;

use App\Events\Engine\GameEvent;

final readonly class BattleResolved implements GameEvent
{
	public function __construct(
		public int $reportId,
		public int $fleetId,
		public ?int $planetId,
		public array $participantIds,
		public int $winner,
	)
	{
	}
}

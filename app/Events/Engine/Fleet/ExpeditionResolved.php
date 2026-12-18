<?php

namespace App\Events\Engine\Fleet;

use App\Engine\Enums\ExpeditionOutcome;
use App\Events\Engine\GameEvent;

final readonly class ExpeditionResolved implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $fleetId,
		public ExpeditionOutcome $outcome,
	)
	{
	}
}

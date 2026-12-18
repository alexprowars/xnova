<?php

namespace App\Events\Engine\Production;

use App\Events\Engine\GameEvent;

interface ProductionCompleted extends GameEvent
{
	public int $userId { get; }
	public int $planetId { get; }
}

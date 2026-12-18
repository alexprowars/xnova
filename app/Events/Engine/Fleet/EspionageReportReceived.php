<?php

namespace App\Events\Engine\Fleet;

use App\Events\Engine\GameEvent;

final readonly class EspionageReportReceived implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $fleetId,
		public int $planetId,
		public array $report,
	)
	{
	}
}

<?php

namespace App\Events\Engine\Alliance;

use App\Events\Engine\GameEvent;

final readonly class AllianceLeadershipTransferred implements GameEvent
{
	public function __construct(
		public int $previousLeaderId,
		public int $userId,
		public int $allianceId,
	)
	{
	}
}

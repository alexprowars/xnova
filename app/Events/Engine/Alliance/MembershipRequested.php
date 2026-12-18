<?php

namespace App\Events\Engine\Alliance;

use App\Events\Engine\GameEvent;

final readonly class MembershipRequested implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $allianceId,
		public int $requestId,
	)
	{
	}
}

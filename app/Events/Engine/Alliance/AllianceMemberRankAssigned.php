<?php

namespace App\Events\Engine\Alliance;

use App\Events\Engine\GameEvent;

final readonly class AllianceMemberRankAssigned implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $allianceId,
		public ?int $rank,
	)
	{
	}
}

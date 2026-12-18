<?php

namespace App\Events\Engine\Alliance;

use App\Events\Engine\GameEvent;

final readonly class DiplomaticAgreementAccepted implements GameEvent
{
	public function __construct(
		public int $allianceId,
		public int $otherAllianceId,
		public int $type,
	)
	{
	}
}

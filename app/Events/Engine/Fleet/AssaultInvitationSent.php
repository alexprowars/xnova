<?php

namespace App\Events\Engine\Fleet;

use App\Events\Engine\GameEvent;

final readonly class AssaultInvitationSent implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $assaultId,
		public int $invitedUserId,
	)
	{
	}
}

<?php

namespace App\Events\Engine\Economy;

use App\Events\Engine\GameEvent;

final readonly class ResourcesPurchased implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public array $resources,
		public int $creditsSpent,
	)
	{
	}
}

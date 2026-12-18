<?php

namespace App\Events\Engine\Economy;

use App\Events\Engine\GameEvent;

final readonly class ResourcesExchanged implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public string $resourceSpent,
		public int|float $amountSpent,
		public array $resourcesReceived,
	)
	{
	}
}

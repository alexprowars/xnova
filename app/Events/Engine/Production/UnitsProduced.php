<?php

namespace App\Events\Engine\Production;

final readonly class UnitsProduced implements ProductionCompleted
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public array $amounts,
		public array $completedOrderIds,
	)
	{
	}
}

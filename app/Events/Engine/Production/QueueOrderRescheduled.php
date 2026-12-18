<?php

namespace App\Events\Engine\Production;

use App\Engine\Enums\QueueType;
use App\Events\Engine\GameEvent;
use Carbon\CarbonImmutable;

final readonly class QueueOrderRescheduled implements GameEvent
{
	public function __construct(
		public int $userId,
		public int $planetId,
		public int $queueId,
		public QueueType $type,
		public CarbonImmutable $finishesAt,
	)
	{
	}
}

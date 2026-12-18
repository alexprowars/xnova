<?php

namespace App\Events\Engine\Production;

use App\Events\Engine\GameEvent;
use App\Models\Queue;
use Carbon\CarbonImmutable;

abstract readonly class ResearchEvent implements GameEvent
{
	public int $userId;
	public int $planetId;
	public int $queueId;
	public int $researchId;
	public int $level;
	public CarbonImmutable $startedAt;
	public CarbonImmutable $finishesAt;

	public function __construct(Queue $order)
	{
		$this->userId = $order->user_id;
		$this->planetId = $order->planet_id;
		$this->queueId = $order->id;
		$this->researchId = $order->object_id;
		$this->level = $order->level;
		$this->startedAt = $order->date;
		$this->finishesAt = $order->date_end;
	}
}

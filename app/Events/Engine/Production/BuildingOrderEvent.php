<?php

namespace App\Events\Engine\Production;

use App\Engine\Enums\QueueConstructionType;
use App\Events\Engine\GameEvent;
use App\Models\Queue;
use Carbon\CarbonImmutable;

abstract readonly class BuildingOrderEvent implements GameEvent
{
	public int $userId;
	public int $planetId;
	public int $queueId;
	public int $buildingId;
	public QueueConstructionType $operation;
	public int $targetLevel;
	public ?CarbonImmutable $startedAt;
	public ?CarbonImmutable $finishesAt;

	public function __construct(Queue $order)
	{
		$this->userId = $order->user_id;
		$this->planetId = $order->planet_id;
		$this->queueId = $order->id;
		$this->buildingId = $order->object_id;
		$this->operation = $order->operation;
		$this->targetLevel = $order->level - ($order->operation === QueueConstructionType::DESTROY ? 1 : 0);
		$this->startedAt = $order->date;
		$this->finishesAt = $order->date_end;
	}
}

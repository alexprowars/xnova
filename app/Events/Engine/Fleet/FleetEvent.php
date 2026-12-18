<?php

namespace App\Events\Engine\Fleet;

use App\Engine\Fleet\MissionType;
use App\Events\Engine\GameEvent;
use App\Models\Fleet;
use Carbon\CarbonImmutable;

abstract readonly class FleetEvent implements GameEvent
{
	public int $fleetId;
	public int $userId;
	public MissionType $mission;
	public ?int $targetUserId;
	public array $origin;
	public array $destination;
	public CarbonImmutable $arrivesAt;
	public ?CarbonImmutable $holdsUntil;
	public ?CarbonImmutable $returnsAt;

	public function __construct(Fleet $fleet)
	{
		$this->fleetId = $fleet->id;
		$this->userId = $fleet->user_id;
		$this->mission = $fleet->mission;
		$this->targetUserId = $fleet->target_user_id;
		$this->origin = $fleet->getOriginCoordinates()->toArray();
		$this->destination = $fleet->getDestinationCoordinates()->toArray();
		$this->arrivesAt = $fleet->start_date;
		$this->holdsUntil = $fleet->end_stay;
		$this->returnsAt = $fleet->end_date;
	}
}

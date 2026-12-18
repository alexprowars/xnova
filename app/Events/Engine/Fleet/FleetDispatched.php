<?php

namespace App\Events\Engine\Fleet;

use App\Models\Fleet;

final readonly class FleetDispatched extends FleetEvent
{
	public ?int $assaultId;
	public array $units;
	public array $cargo;

	public function __construct(Fleet $fleet)
	{
		parent::__construct($fleet);

		$this->assaultId = $fleet->assault_id;
		$this->units = $fleet->entities->pluck('count', 'id')->all();
		$this->cargo = [
			'metal' => $fleet->resource_metal ?? 0,
			'crystal' => $fleet->resource_crystal ?? 0,
			'deuterium' => $fleet->resource_deuterium ?? 0,
		];
	}
}

<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class PlanetEntityUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
	use Dispatchable;

	public function __construct(
		public readonly int $userId,
		public readonly int $planetId,
	)
	{
	}

	public function broadcastWith(): array
	{
		return [
			'id' => $this->planetId,
		];
	}

	public function broadcastOn(): PrivateChannel
	{
		return new PrivateChannel('user.' . $this->userId);
	}
}

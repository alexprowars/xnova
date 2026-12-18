<?php

namespace App\Engine\Ai\Runtime;

use App\Events\Engine\Fleet\EspionageReportReceived;
use App\Events\Engine\Fleet\FleetLanded;
use App\Events\Engine\Fleet\FleetMissionEnded;
use App\Events\Engine\Fleet\ResourcesDelivered;
use App\Events\Engine\Production\BuildingOrderCompleted;
use App\Events\Engine\Production\ProductionCompleted;
use App\Events\Engine\Production\ResearchCompleted;
use App\Events\Engine\Production\UnitsProduced;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\Cache;

final readonly class TurnSignals
{
	private function __construct(private array $signals)
	{
	}

	public static function record(
		ProductionCompleted|FleetLanded|FleetMissionEnded|ResourcesDelivered|EspionageReportReceived $event,
	): bool
	{
		$store = Cache::getStore();

		if (!$store instanceof RedisStore) {
			return true;
		}

		$signal = match (true) {
			$event instanceof BuildingOrderCompleted => 'development:' . $event->planetId,
			$event instanceof ResearchCompleted => 'research',
			$event instanceof UnitsProduced => 'fleet:' . $event->planetId,
			$event instanceof ResourcesDelivered => 'resources:' . $event->planetId,
			$event instanceof FleetLanded => 'fleet:' . $event->planetId,
			$event instanceof FleetMissionEnded => 'slot',
			$event instanceof EspionageReportReceived => 'espionage',
			default => 'all',
		};

		$key = $store->getPrefix() . 'ai:wake:' . $event->userId;
		$redis = $store->connection();

		if ($redis->sadd($key, 'pending', $signal) < 2) {
			return false;
		}

		$redis->expire($key, max(60, (int) config('ai.min_interval_seconds', 300)) + 60);

		return true;
	}

	public static function consume(int $userId): self
	{
		$store = Cache::getStore();

		if (!$store instanceof RedisStore) {
			return new self([]);
		}

		$key = $store->getPrefix() . 'ai:wake:' . $userId;
		$signals = $store->connection()->spop($key, PHP_INT_MAX);

		return new self(array_fill_keys($signals ?: [], true));
	}

	public function fleet(int $planetId, array $timing): bool
	{
		return empty($this->signals)
			|| isset($this->signals['all'])
			|| isset($this->signals['research'])
			|| isset($this->signals['espionage'])
			|| isset($this->signals['fleet:' . $planetId])
			|| isset($this->signals['resources:' . $planetId])
			|| (isset($this->signals['slot']) && ($timing['waiting_for_slot'] ?? true));
	}

	public function development(int $planetId): bool
	{
		return isset($this->signals['development:' . $planetId]) || isset($this->signals['research']);
	}

	public function resources(int $planetId): bool
	{
		return empty($this->signals) || isset($this->signals['resources:' . $planetId]);
	}
}

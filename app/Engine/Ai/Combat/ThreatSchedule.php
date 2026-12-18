<?php

namespace App\Engine\Ai\Combat;

use App\Events\Engine\Fleet\FleetEvent;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\Cache;

class ThreatSchedule
{
	private const KEY = 'ai:incoming-fleets';

	public function track(FleetEvent $event): void
	{
		$store = Cache::getStore();

		if (!$store instanceof RedisStore || !in_array($event->mission, ThreatAssessment::MISSIONS, true)) {
			return;
		}

		$store->connection()->zadd(
			$store->getPrefix() . self::KEY,
			$event->arrivesAt->timestamp,
			(string) $event->fleetId,
		);
	}

	public function remove(FleetEvent $event): void
	{
		$store = Cache::getStore();

		if ($store instanceof RedisStore && in_array($event->mission, ThreatAssessment::MISSIONS, true)) {
			$store->connection()->zrem($store->getPrefix() . self::KEY, (string) $event->fleetId);
		}
	}

	public function targets(int $minutes): array
	{
		$query = ThreatAssessment::incoming($minutes)
			->whereNotNull('target_user_id')
			->whereColumn('user_id', '!=', 'target_user_id');

		$store = Cache::getStore();

		if ($store instanceof RedisStore) {
			$ids = $this->dueFleets($store, $minutes);

			if ($ids !== null) {
				if (empty($ids)) {
					return [];
				}

				$query->whereKey($ids);
			}
		}

		return $query->distinct()->pluck('target_user_id')->all();
	}

	private function dueFleets(RedisStore $store, int $minutes): ?array
	{
		$key = $store->getPrefix() . self::KEY;
		$redis = $store->connection();
		$deadline = now()->addMinutes($minutes)->timestamp;
		$entries = $redis->zrangebyscore($key, '-inf', $deadline, ['withscores' => true]);
		$refresh = max(1, (int) config('ai.threat_sync_minutes', 5));

		if (($entries['synced'] ?? 0) > now()->subMinutes($refresh)->timestamp) {
			unset($entries['synced']);

			return array_keys($entries);
		}

		$lock = Cache::lock(self::KEY . ':sync', 30);

		if (!$lock->get()) {
			return null;
		}

		try {
			$redis->del($key);

			$window = max($minutes, (int) config('ai.reserve_slot_minutes'), (int) config('ai.threat_minutes'));
			$fleets = ThreatAssessment::incoming($window + $refresh)->get(['id', 'start_date']);
			$scores = ['synced' => now()->timestamp];

			foreach ($fleets as $fleet) {
				$scores[$fleet->id] = $fleet->start_date->timestamp;
			}

			$redis->zadd($key, $scores);
			$redis->expire($key, $refresh * 60);
		} finally {
			$lock->release();
		}

		$ids = $redis->zrangebyscore($key, '-inf', $deadline);

		return array_values(array_diff($ids, ['synced']));
	}
}

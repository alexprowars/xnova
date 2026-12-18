<?php

namespace App\Engine\Ai\Runtime;

use App\Engine\Ai\Economy\ResourceValue;
use App\Engine\Enums\QueueType;
use App\Engine\Game;
use App\Engine\QueueManager;
use App\Models\Planet;
use Carbon\CarbonImmutable;

class TurnSchedule
{
	public function __construct(private int $aiId)
	{
	}

	public function earliestRun(): CarbonImmutable
	{
		return now()->addSeconds(max(60, (int) config('ai.min_interval_seconds', 600)))->ceilMinute();
	}

	public function nextRun(string $activity): CarbonImmutable
	{
		$speed = $activity === 'fleet' ? Game::getSpeed('fleet') : Game::getSpeed('build');
		$seconds = (int) config('ai.' . $activity . '_interval_seconds', 600) / ($speed > 0 ? $speed : 1);
		$minutes = max(1, (int) ceil(max((int) config('ai.min_interval_seconds', 600), $seconds) / 60));
		$minute = intdiv($this->earliestRun()->timestamp, 60);

		// Постоянная фаза распределяет ботов по минутам, в том числе после перезапуска.
		$minute += ($this->aiId % $minutes - $minute % $minutes + $minutes) % $minutes;

		return now()->setTimestamp($minute * 60);
	}

	private function idleRun(): CarbonImmutable
	{
		$minutes = max(1, (int) config('ai.idle_interval_minutes', 30));

		return now()->addMinutes($minutes)->ceilMinute()->max($this->earliestRun());
	}

	public function nextTurn(TurnState $turn): CarbonImmutable
	{
		$normal = $this->nextRun('fleet')->timestamp;
		$next = empty($turn->data['schedule']) ? $normal : $this->idleRun()->timestamp;
		$requests = array_filter(
			$turn->data['resource_requests'],
			fn(array $request) => $request['expires_at'] > now()->timestamp,
		);

		foreach ($turn->data['schedule'] as $planetId => $timing) {
			$canSupply = $timing['can_supply'] ?? false;

			if ($canSupply && array_any($requests, fn($request, $id) => $id !== $planetId)) {
				$timing['fleet_at'] = min($timing['fleet_at'], $normal);
				$turn->data['schedule'][$planetId] = $timing;
			}

			$next = min($next, $timing['fleet_at'] ?? $normal, $timing['development_at'] ?? $normal);
		}

		return now()->setTimestamp($next);
	}

	public function resourcesReady(Planet $planet, TurnState $turn): bool
	{
		$request = $turn->data['resource_requests'][$planet->id];

		if ($request['expires_at'] <= now()->timestamp) {
			return false;
		}

		$hours = ResourceValue::waitHours($planet, $request['resources']);

		if (!is_finite($hours)) {
			return false;
		}

		$turn->data['schedule'][$planet->id]['development_at'] = min(
			$turn->data['schedule'][$planet->id]['development_at'],
			now()->timestamp + (int) ceil($hours * 3600),
		);

		return $hours <= 0;
	}

	public function scheduleFleet(Planet $planet, TurnState $turn, bool $canFly, ?int $idleUntil): void
	{
		$timing = $turn->data['schedule'][$planet->id] ?? [];
		$timing['can_supply'] = $canFly && $planet->deuterium >= 1
			&& ($planet->getLevel(202) > 0 || $planet->getLevel(203) > 0);

		$next = $this->idleRun();

		if ($canFly && $planet->deuterium < 1) {
			$hours = ResourceValue::waitHours($planet, ['deuterium' => 1]);

			if (is_finite($hours)) {
				$ready = now()->addSeconds((int) ceil($hours * 3600))->ceilMinute();
				$next = $next->min($ready->max($this->nextRun('fleet')));
			}
		} elseif ($canFly) {
			$normal = $this->nextRun('fleet');

			if ($idleUntil === null || $idleUntil <= $normal->timestamp) {
				$next = $normal;
			} elseif ($idleUntil < $next->timestamp) {
				$next = now()->setTimestamp($idleUntil)->ceilMinute();
			}
		}

		$timing['fleet_at'] = $next->timestamp;
		$turn->data['schedule'][$planet->id] = $timing;
	}

	public function nextDevelopmentRun(Planet $planet, QueueManager $queue, ?float $resourceHours): CarbonImmutable
	{
		$next = null;
		$research = $queue->getResearch();
		$items = $queue->get()->reject(fn($item) => $item->type === QueueType::RESEARCH);

		if ($research) {
			$items->push($research);
		}

		$shipyardEnd = null;

		foreach ($items as $item) {
			if (!$item->date) {
				continue;
			}

			$end = $item->date_end;

			if ($item->type === QueueType::SHIPYARD) {
				// date_end верфи означает готовность одной единицы, а нужна вся очередь.
				$start = $shipyardEnd && $shipyardEnd->greaterThan($item->date) ? $shipyardEnd : $item->date;
				$shipyardEnd = $start->addSeconds($item->getTime() * $item->level);
				continue;
			}

			if ($end) {
				$next = $next?->min($end) ?? $end;
			}
		}

		if ($shipyardEnd) {
			$next = $next?->min($shipyardEnd) ?? $shipyardEnd;
		}

		if ($resourceHours !== null && is_finite($resourceHours)) {
			$ready = now()->addSeconds((int) ceil($resourceHours * 3600));

			$next = $next?->min($ready) ?? $ready;
		}

		// Долгое накопление или строительство не откладывает пересмотр остальных целей на недели.
		$review = now()->addSeconds((int) ceil(max(1 / 60, (float) config('ai.saving_horizon_hours', 3)) * 3600));

		return ($next ?? $this->nextRun('development'))->min($review)->max($this->earliestRun());
	}
}

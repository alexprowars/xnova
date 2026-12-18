<?php

namespace App\Engine\Ai\World;

use App\Engine\Ai\Economy\ResourceValue;
use App\Engine\Enums\MessageType;
use App\Engine\Enums\PlanetType;
use App\Events\Engine\Fleet\EspionageReportReceived;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\Cache;

class SpyReports
{
	private const LIMIT = 200;

	private function key(int $userId): string
	{
		return 'ai:reports:v1:' . $userId;
	}

	public function forPlayer(int $userId): array
	{
		$key = $this->key($userId);
		$history = Cache::get($key);

		if ($history === null) {
			$history = Cache::lock($key . ':lock', 10)->block(2, function () use ($key, $userId) {
				return Cache::remember($key, $this->lifetime(), fn() => $this->load($userId));
			});
		}

		$reports = [];
		$cutoff = now()->timestamp - $this->lifetime();

		foreach ($history as $report) {
			if ($report['date'] >= $cutoff) {
				$reports[$report['position']] ??= $report;
			}
		}

		return $reports;
	}

	public function receive(EspionageReportReceived $event): void
	{
		$key = $this->key($event->userId);

		$store = Cache::getStore();

		if ($store instanceof RedisStore && !$store->connection()->exists($store->getPrefix() . $key)) {
			return;
		}

		$timestamp = CarbonImmutable::parse($event->report['date'])->timestamp;
		$report = $this->parse($event->report, $timestamp);

		Cache::lock($key . ':lock', 10)->block(2, function () use ($key, $report) {
			$history = Cache::get($key);

			if ($history === null) {
				return;
			}

			array_unshift($history, $report);
			usort($history, fn(array $a, array $b) => $b['date'] <=> $a['date']);

			Cache::put($key, array_slice($history, 0, self::LIMIT), $this->lifetime());
		});
	}

	private function lifetime(): int
	{
		return (int) config('ai.report_lifetime_minutes', 120) * 60;
	}

	private function load(int $userId): array
	{
		$messages = Message::query()
			->where('user_id', $userId)
			->where('type', MessageType::Spy)
			->where('message->type', 'MissionEspionage')
			->where('date', '>=', now()->subSeconds($this->lifetime()))
			->orderByDesc('date')
			->orderByDesc('id')
			->limit(self::LIMIT)
			->get(['date', 'message']);

		$history = [];

		foreach ($messages as $message) {
			$data = $message->message['data'] ?? [];

			if (!empty($data['rows'][0]['planet'])) {
				$history[] = $this->parse($data, $message->date->timestamp);
			}
		}

		return $history;
	}

	private function parse(array $data, int $timestamp): array
	{
		$resourceRow = $data['rows'][0];
		$position = $resourceRow['planet'];
		$type = $position['type'] ?? 0;
		$positionKey = implode(':', [
			$position['galaxy'],
			$position['system'],
			$position['planet'],
			$type instanceof PlanetType ? $type->value : $type,
		]);

		$report = [
			'position' => $positionKey,
			'date' => $timestamp,
			'user_id' => $resourceRow['user']['id'] ?? null,
			'resources' => $resourceRow['resources'] ?? [],
			'units' => [],
			'technologies' => [],
			'technologies_known' => false,
			'fleet_known' => false,
			'defense_known' => false,
		];

		foreach ($data['rows'] ?? [] as $row) {
			$title = $row['title'] ?? '';
			$isFleet = $title === 'fleet_engine.espionage.fleet';
			$isDefense = $title === 'fleet_engine.espionage.defense';
			$isTech = $title === 'main.tech.100';
			$report['fleet_known'] = $report['fleet_known'] || $isFleet;
			$report['defense_known'] = $report['defense_known'] || $isDefense;
			$report['technologies_known'] = $report['technologies_known'] || $isTech;

			if (!$isFleet && !$isDefense && !$isTech) {
				continue;
			}

			foreach ($row['items'] ?? [] as $item) {
				$report[$isTech ? 'technologies' : 'units'][$item['id']] = (int) $item['lv'];
			}
		}

		$report['raid_possible'] = $report['fleet_known']
			&& $report['defense_known']
			&& ResourceValue::loot($report['resources']) >= (float) config('ai.min_raid_profit', 1000);

		return $report;
	}
}

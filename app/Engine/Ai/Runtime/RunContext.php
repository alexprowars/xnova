<?php

namespace App\Engine\Ai\Runtime;

use App\Engine\Ai\Combat\ThreatAssessment;
use App\Engine\Ai\Combat\ThreatSchedule;
use App\Engine\Ai\World\ColonizationMap;
use App\Engine\Ai\World\SpyReports;
use App\Models\Ai;
use App\Models\Fleet;
use App\Models\Planet;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class RunContext
{
	private ?array $bots = null;
	private ?int $activeHumans = null;
	private array $reports = [];
	private ?ColonizationMap $colonization = null;

	/** @var array<int, Collection<int, Fleet>> */
	private array $fleets = [];
	private array $simulations = [];
	private array $decisions = [];
	private ?array $escapeSlots = null;

	public function needsEscapeSlot(int $userId): bool
	{
		$this->escapeSlots ??= array_fill_keys(
			new ThreatSchedule()->targets((int) config('ai.reserve_slot_minutes', 30)),
			true,
		);

		return isset($this->escapeSlots[$userId]);
	}

	/** @return Collection<int, Fleet> */
	public function fleets(int $userId): Collection
	{
		return $this->fleets[$userId] ??= Fleet::query()
			->where('user_id', $userId)
			->get([
				'id', 'user_id', 'mission', 'mess',
				'end_galaxy', 'end_system', 'end_planet', 'end_type',
				'resource_metal', 'resource_crystal', 'resource_deuterium',
			])
			->keyBy('id');
	}

	public function hasSimulationBudget(int $userId): bool
	{
		return ($this->simulations[$userId] ?? 0) < (int) config('ai.simulations_per_turn', 12);
	}

	public function useSimulation(int $userId): bool
	{
		$count = $this->simulations[$userId] ?? 0;

		if ($count >= (int) config('ai.simulations_per_turn', 12)) {
			$this->decision($userId, 'simulation_budget');

			return false;
		}

		$this->simulations[$userId] = $count + 1;

		return true;
	}

	public function decision(int $userId, string $reason): void
	{
		$this->decisions[$userId][$reason] = ($this->decisions[$userId][$reason] ?? 0) + 1;
	}

	public function metrics(int $userId): array
	{
		return ['simulations' => $this->simulations[$userId] ?? 0, 'decisions' => $this->decisions[$userId] ?? []];
	}

	/** @return array<int, true> */
	public function bots(): array
	{
		return $this->bots ??= Cache::remember(
			'ai:bots',
			now()->addSeconds((int) config('ai.world_cache_seconds', 300)),
			fn() => Ai::query()
				->pluck('user_id')
				->mapWithKeys(fn(int $id) => [$id => true])
				->all(),
		);
	}

	public function activeHumans(): int
	{
		return $this->activeHumans ??= Cache::remember(
			'ai:active-humans:' . config('ai.active_humans_hours'),
			now()->addMinute(),
			fn() => User::query()
				->whereNotIn('id', Ai::query()->select('user_id'))
				->whereNull('vacation')
				->whereNull('blocked_at')
				->whereDoesntHave('roles')
				->where('onlinetime', '>=', now()->subHours((int) config('ai.active_humans_hours', 24)))
				->count(),
		);
	}

	public function reports(int $userId): array
	{
		return $this->reports[$userId] ??= new SpyReports()->forPlayer($userId);
	}

	public function colonization(): ColonizationMap
	{
		return $this->colonization ??= new ColonizationMap();
	}

	public function recordFleet(Fleet $fleet): void
	{
		// Если карта ещё не загружена, будущая загрузка уже увидит флот в БД.
		$this->colonization?->recordFleet($fleet);

		if (in_array($fleet->mission, ThreatAssessment::MISSIONS, true)) {
			$this->escapeSlots = null;
		}

		if (isset($this->fleets[$fleet->user_id])) {
			$this->fleets[$fleet->user_id]->put($fleet->id, $fleet);
		}
	}

	public function recordPlanet(Planet $planet): void
	{
		$this->colonization?->recordPlanet($planet);
	}

	public function forgetPlayer(int $userId): void
	{
		unset(
			$this->reports[$userId],
			$this->fleets[$userId],
			$this->simulations[$userId],
			$this->decisions[$userId],
		);
	}
}

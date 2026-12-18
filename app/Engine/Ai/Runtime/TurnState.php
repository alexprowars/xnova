<?php

namespace App\Engine\Ai\Runtime;

use App\Models\Ai;
use Carbon\CarbonImmutable;

class TurnState
{
	public array $data;
	private array $saved;
	private bool $targetsPruned = false;

	public function __construct(private Ai $ai)
	{
		$this->data = $ai->state ?? [];
		$this->saved = $this->data;
	}

	public function pruneTargets(): void
	{
		if ($this->targetsPruned) {
			return;
		}

		$expiresBefore = now()->subDays(2)->timestamp;

		foreach ($this->data['targets'] ?? [] as $id => $target) {
			if (max($target['scouted_at'] ?? 0, $target['attacked_at'] ?? 0) < $expiresBefore) {
				unset($this->data['targets'][$id]);
			}
		}

		$this->targetsPruned = true;
	}

	public function save(?CarbonImmutable $nextRun = null): void
	{
		$attributes = $nextRun ? ['next_run_at' => $nextRun] : [];

		if ($this->saved === $this->data) {
			if (!$nextRun) {
				return;
			}

			$this->ai->update($attributes);
		} elseif (array_is_list($this->saved)
			|| !empty(array_diff_key($this->saved, $this->data))
			|| $this->ai->getConnection()->getDriverName() !== 'mysql') {
			$this->ai->update(['state' => $this->data] + $attributes);
		} else {
			$this->ai->newQuery()
				->whereKey($this->ai->id)
				->update($this->changes() + $attributes);
		}

		$this->saved = $this->data;

		if ($nextRun) {
			$this->ai->fill(['state' => $this->data] + $attributes)
				->syncOriginalAttributes(['state', 'next_run_at']);
		}
	}

	private function changes(): array
	{
		$changes = [];

		foreach ($this->data as $key => $value) {
			$previous = $this->saved[$key] ?? null;

			if ($value === $previous) {
				continue;
			}

			if ($key !== 'targets' || array_is_list($previous ?? []) || !empty(array_diff_key($previous, $value))) {
				$changes['state->' . $key] = $value;
				continue;
			}

			foreach ($value as $id => $target) {
				if ($target !== ($previous[$id] ?? null)) {
					$changes['state->targets->' . $id] = $target;
				}
			}
		}

		return $changes;
	}
}

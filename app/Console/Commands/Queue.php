<?php

namespace App\Console\Commands;

use App\Engine\Enums\QueueType;
use App\Engine\QueueManager;
use App\Exceptions\Exception;
use App\Models;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Queue extends Command
{
	protected $signature = 'game:queue';

	public function handle(): void
	{
		$planetsId = Models\Queue::query()
			->whereNotNull('date')
			->where('date_end', '<=', now()->addSeconds(5))
			->where(function ($query) {
				$query->where('type', '!=', QueueType::SHIPYARD)
					->orWhereNotExists(Models\Queue::query()
						->from('queues as earlier')
						->selectRaw('1')
						->where('type', QueueType::SHIPYARD)
						->whereColumn('earlier.planet_id', 'queues.planet_id')
						->whereColumn('earlier.id', '<', 'queues.id'));
			})
			->groupBy('planet_id')
			->pluck('planet_id');

		if ($planetsId->isEmpty()) {
			return;
		}

		$planets = Models\Planet::query()
			->with(['user'])
			->whereIn('id', $planetsId)
			->whereHas('user')
			->get();

		foreach ($planets as $planet) {
			try {
				DB::transaction(fn() => (new QueueManager($planet))->update());
			} catch (Exception $e) {
				Log::error("\n\n" . $e->getMessage() . "\n\n");

				$this->error($e->getMessage());
			}
		}
	}
}

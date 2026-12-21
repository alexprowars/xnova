<?php

namespace App\Admin\Tables;

use App\Admin\Access;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class Players
{
	private const int REGISTRATION_DAYS = 30;

	private CarbonImmutable $onlineSince;

	public function __construct()
	{
		$this->onlineSince = now()->subMinutes(config('game.onlinetime'));
	}

	/** @return Builder<User> */
	public function query(): Builder
	{
		$query = User::query();

		if (!Access::isSuperuser(auth()->user())) {
			$query->with(['roles.permissions', 'permissions']);
		}

		return $query;
	}

	public function scopes(): array
	{
		return [
			'online' => fn(Builder $query) => $query->where('onlinetime', '>', $this->onlineSince),
			'new_today' => fn(Builder $query) => $query->where('created_at', '>=', today()),
			'blocked' => fn(Builder $query) => $query->where('blocked_at', '>', now()),
			'vacation' => fn(Builder $query) => $query->whereNotNull('vacation'),
		];
	}

	/**
	 * @param Builder<User> $query
	 * @return Builder<User>
	 */
	private function counts(Builder $query): Builder
	{
		return $query
			->selectRaw('count(*) as total')
			->selectRaw('count(case when onlinetime > ? then 1 end) as online', [$this->onlineSince]);
	}

	/** @param Builder<User> $query */
	public function metrics(Builder $query): array
	{
		$counts = $this->counts($query)
			->selectRaw('count(case when created_at >= ? then 1 end) as new_today', [today()])
			->selectRaw('count(case when blocked_at > ? then 1 end) as blocked', [now()])
			->selectRaw('count(vacation) as vacation')
			->toBase()
			->first();

		return [
			'all' => $counts->total,
			'online' => $counts->online,
			'new_today' => $counts->new_today,
			'blocked' => $counts->blocked,
			'vacation' => $counts->vacation,
		];
	}

	public function population(): array
	{
		$population = $this->counts(User::query())
			->addSelect('race')
			->groupBy('race')
			->toBase()
			->get();

		$byRace = $population->pluck('total', 'race');
		$races = [];

		foreach (__('main.race') as $id => $name) {
			if (!$id && !$byRace->has($id)) {
				continue;
			}

			$races[] = [
				'id' => $id,
				'name' => $name ?: __('admin.no_race'),
				'total' => $byRace->get($id, 0),
			];
		}

		return [
			'total' => $population->sum('total'),
			'online' => $population->sum('online'),
			'races' => $races,
		];
	}

	public function registrations(): array
	{
		$today = today();
		$start = $today->subDays(self::REGISTRATION_DAYS - 1);
		$counts = User::query()
			->where('created_at', '>=', $start)
			->selectRaw('date(created_at) as day, count(*) as total')
			->groupByRaw('date(created_at)')
			->toBase()
			->pluck('total', 'day');

		$days = [];

		for ($date = $start; $date <= $today; $date = $date->addDay()) {
			$key = $date->toDateString();
			$days[$key] = $counts->get($key, 0);
		}

		return $days;
	}

	public function row(User $user): array
	{
		return [
			...$this->activity($user),
			'email' => $user->email,
			'sex' => __('admin.sex_' . $user->sex),
			'blocked_at' => Cell::value($user->blocked_at),
		];
	}

	public function activity(User $user): array
	{
		$blocked = $user->blocked_at?->isFuture() ?? false;
		$status = match (true) {
			$blocked => 'blocked',
			(bool) $user->vacation => 'vacation',
			$user->onlinetime?->greaterThan($this->onlineSince) => 'online',
			default => 'offline',
		};

		return [
			'id' => $user->id,
			'username' => $user->username,
			'portrait' => Cell::portrait($user),
			'status' => $status,
			'coordinates' => $user->galaxy . ':' . $user->system . ':' . $user->planet,
			'race' => __('main.race.' . $user->race),
			'race_id' => $user->race,
			'created_at' => Cell::value($user->created_at),
			'onlinetime' => Cell::value($user->onlinetime),
			'editable' => Access::canManageUser(auth()->user(), $user),
		];
	}
}

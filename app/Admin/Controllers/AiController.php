<?php

namespace App\Admin\Controllers;

use App\Admin\Tables\Cell;
use App\Admin\Tables\Listing;
use App\Engine\Ai\Development\StrategyType;
use App\Models\Ai;
use App\Services\UserService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AiController
{
	public function index(Listing $listing): Response
	{
		return $listing->render(
			resource: 'ai',
			query: Ai::query()->with('user'),
			columns: ['id', 'user', 'active', 'strategy', 'next_run_at'],
			sortable: ['id', 'active', 'strategy', 'next_run_at'],
			row: fn(Ai $ai) => [
				'id' => $ai->id,
				'user' => Cell::user($ai->user),
				'active' => $ai->active,
				'strategy' => $ai->strategy->getLabel(),
				'next_run_at' => Cell::value($ai->next_run_at),
			],
			exact: ['id', 'user_id'],
			scopes: [
				'enabled' => fn(Builder $query) => $query->where('active', true),
				'disabled' => fn(Builder $query) => $query->where('active', false),
			],
		);
	}

	public function create(): Response
	{
		return $this->edit(new Ai());
	}

	public function edit(Ai $ai): Response
	{
		return Inertia::render('Bot', [
			'resource' => 'ai',
			'id' => $ai->id,
			'user' => Cell::user($ai->user),
			'values' => [
				'active' => $ai->active ?? false,
				'strategy' => ($ai->strategy ?? StrategyType::BALANCED)->value,
			],
			'strategies' => collect(StrategyType::cases())->mapWithKeys(fn(StrategyType $type) => [
				$type->value => $type->getLabel(),
			]),
		]);
	}

	public function store(Request $request): RedirectResponse
	{
		return $this->update($request, new Ai());
	}

	public function update(Request $request, Ai $ai): RedirectResponse
	{
		$data = $request->validate([
			'active' => 'required|boolean',
			'strategy' => ['required', Rule::enum(StrategyType::class)],
		]);

		DB::transaction(function () use ($ai, $data) {
			if (!$ai->exists) {
				$user = UserService::creation([
					'name' => 'Bot ' . Str::random(8),
					'email' => Str::uuid() . '@local',
					'password' => Str::random(40),
				]);

				$user->update([
					'race' => random_int(1, 4),
					'sex' => random_int(1, 2),
					'avatar' => random_int(1, 8),
				]);

				$ai->user_id = $user->id;
			}

			$ai->fill($data)->save();
		});

		return to_route('admin.ai.edit', $ai)->with('admin_notice', __('admin.saved'));
	}
}

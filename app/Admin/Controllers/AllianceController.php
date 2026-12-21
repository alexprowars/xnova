<?php

namespace App\Admin\Controllers;

use App\Admin\Tables\Cell;
use App\Admin\Tables\Listing;
use App\Admin\Tables\Records;
use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class AllianceController
{
	public function index(Listing $listing): Response
	{
		return $listing->render(
			resource: 'alliances',
			query: Alliance::query()->with('user')->withCount('members'),
			columns: ['id', 'name', 'tag', 'user', 'members_count', 'created_at'],
			sortable: ['id', 'name', 'tag', 'members_count', 'created_at'],
			row: Records::alliance(...),
			exact: ['id', 'user_id'],
			searchable: ['name', 'tag'],
			scopes: [
				'open' => fn(Builder $query) => $query->where('public', true),
				'closed' => fn(Builder $query) => $query->where('public', false),
			],
		);
	}

	public function create(): Response
	{
		return Inertia::render('Alliance', [
			'resource' => 'alliances',
			'values' => ['name' => '', 'tag' => '', 'user_id' => null],
		]);
	}

	public function edit(Alliance $alliance): Response
	{
		$members = $alliance->members()
			->with('user')
			->orderBy('id')
			->paginate(20, ['*'], 'members_page')
			->withQueryString()
			->through(fn(AllianceMember $member) => [
				'id' => $member->id,
				'user' => Cell::user($member->user),
				'rank' => $member->rank,
				'leader' => $member->user_id === $alliance->user_id,
				'created_at' => Cell::value($member->created_at),
			]);

		return Inertia::render('Alliance', [
			'resource' => 'alliances',
			'id' => $alliance->id,
			'title' => $alliance->name,
			'values' => [
				...$alliance->only(['name', 'tag', 'user_id', 'description', 'text', 'request', 'web']),
				'public' => (bool) $alliance->public,
				'photo' => null,
			],
			'ranks' => collect($alliance->ranks)->map(fn(array $rank) => $rank['name']),
			'rows' => $members,
			'image' => $alliance->getFirstMediaUrl(),
		]);
	}

	public function store(Request $request): RedirectResponse
	{
		return $this->update($request, new Alliance());
	}

	public function update(Request $request, Alliance $alliance): RedirectResponse
	{
		$rules = [
			'name' => 'required|string|max:32',
			'tag' => [
				'required',
				'string',
				'max:8',
				Rule::unique('alliances')->ignore($alliance->id)->whereNull('deleted_at'),
			],
			'user_id' => 'required|integer|exists:users,id,deleted_at,NULL',
		];

		if ($alliance->exists) {
			$rules = [
				...$rules,
				'description' => 'nullable|string|max:16000',
				'text' => 'nullable|string|max:16000',
				'request' => 'nullable|string|max:16000',
				'web' => 'nullable|url:http,https|max:255',
				'public' => 'required|boolean',
				'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
			];
		}

		$data = $request->validate($rules);

		DB::transaction(function () use ($alliance, $data, $request) {
			if ($alliance->exists) {
				$alliance->refreshForUpdate();
			}

			$leader = User::query()->lockForUpdate()->findOrFail($data['user_id']);

			if ($leader->alliance_id && $leader->alliance_id !== $alliance->id) {
				throw ValidationException::withMessages(['user_id' => __('admin.leader_in_alliance')]);
			}

			unset($data['photo']);

			$alliance->fill($data)->save();
			$alliance->members()->firstOrCreate(['user_id' => $leader->id]);

			$leader->update(['alliance_id' => $alliance->id, 'alliance_name' => $alliance->name]);

			User::query()
				->where('alliance_id', $alliance->id)
				->update(['alliance_name' => $alliance->name]);

			$alliance->update(['total_members' => $alliance->members()->count()]);

			if ($request->hasFile('photo')) {
				$alliance->addMediaFromRequest('photo')->toMediaCollection();
			}
		});

		return to_route('admin.alliances.edit', $alliance)->with(
			'admin_notice',
			__('admin.saved'),
		);
	}
}

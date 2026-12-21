<?php

namespace App\Admin\Controllers;

use App\Admin\Access;
use App\Facades\Vars;
use App\Models\Blocked;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class UserActionController
{
	public function __invoke(Request $request, User $user): RedirectResponse
	{
		$data = $request->validate([
			'action' => 'required|in:ban,unban,vacation,delete',
			'until' => 'required_if:action,ban,vacation|nullable|date|after:now',
			'reason' => 'nullable|string|max:250',
			'immediate' => 'sometimes|boolean',
		]);

		Access::authorize(
			match ($data['action']) {
				'ban' => 'users-block',
				'unban' => 'users-unblock',
				default => 'users',
			},
		);
		Access::authorizeUser($user);

		if (in_array($data['action'], ['ban', 'delete'], true)) {
			abort_if($user->id === 1 || $user->id === $request->user()->id, 403);
		}

		DB::transaction(function () use ($user, $data) {
			$user->refreshForUpdate();
			Access::authorizeUser($user);

			match ($data['action']) {
				'ban' => $this->ban($user, $data['until'], $data['reason'] ?? ''),
				'unban' => $this->unban($user),
				'vacation' => $this->startVacation($user, $data['until']),
				'delete' => $this->delete($user, $data['immediate'] ?? false),
				default => abort(422),
			};
		});

		return $user->trashed()
			? to_route('admin.users.index')->with('admin_notice', __('admin.saved'))
			: back()->with('admin_notice', __('admin.saved'));
	}

	private function ban(User $user, string $until, string $reason): void
	{
		Blocked::create([
			'user_id' => $user->id,
			'reason' => $reason,
			'longer' => $until,
			'author_id' => auth()->id(),
		]);

		$user->update(['blocked_at' => $until]);
	}

	private function unban(User $user): void
	{
		Blocked::query()->whereBelongsTo($user)->delete();

		$user->blocked_at = null;

		if ($user->vacation?->timestamp === 0) {
			$user->vacation = null;
		}

		$user->save();
	}

	private function startVacation(User $user, string $until): void
	{
		$startedAt = now();
		$ids = [4, 12, 212];

		foreach (Vars::getResources() as $resource) {
			$ids[] = Vars::getIdByName($resource . '_mine');
		}

		$planets = $user->planets()->lockForUpdate()->get();

		foreach ($planets as $planet) {
			$planet->setRelation('user', $user);
			$planet->getProduction($startedAt)->update();

			foreach ($planet->entities->whereIn('entity_id', $ids) as $entity) {
				$entity->setFactor(0);
				$entity->save();
			}
		}

		$user->update(['vacation' => $until]);
	}

	private function delete(User $user, bool $immediate): void
	{
		if ($immediate) {
			$user->delete();
		} else {
			$user->update(['delete_time' => now()->addDays(7)]);
		}
	}
}

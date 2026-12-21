<?php

namespace App\Admin\Controllers;

use App\Models\Alliance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AllianceMemberController
{
	public function __invoke(Request $request, Alliance $alliance, int $member): RedirectResponse
	{
		$data = $request->validate([
			'action' => 'required|in:delete,leader,rank',
			'rank' => 'nullable|integer|min:0',
		]);

		DB::transaction(function () use ($alliance, $member, $data) {
			$alliance->refreshForUpdate();

			$member = $alliance->members()
				->lockForUpdate()
				->findOrFail($member);

			if ($data['action'] === 'delete') {
				if ($alliance->user_id === $member->user_id) {
					throw ValidationException::withMessages([
						'member' => __('admin.transfer_leader_first'),
					]);
				}

				$alliance->deleteMember($member->user_id);

				Cache::forget('app::planetlist_' . $member->user_id);
			} elseif ($data['action'] === 'leader') {
				$alliance->update(['user_id' => $member->user_id]);
			} else {
				$rank = $data['rank'] ?? null;

				if ($rank !== null && !isset($alliance->ranks[$rank])) {
					throw ValidationException::withMessages(['rank' => __('admin.invalid_rank')]);
				}

				$member->update(['rank' => $rank]);
			}
		});

		return back()->with('admin_notice', __('admin.saved'));
	}
}

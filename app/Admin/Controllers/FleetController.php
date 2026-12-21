<?php

namespace App\Admin\Controllers;

use App\Admin\Tables\Listing;
use App\Admin\Tables\Records;
use App\Models\Fleet;
use App\Services\FleetService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;

final class FleetController
{
	public function index(Listing $listing): Response
	{
		return $listing->render(
			resource: 'fleets',
			query: Fleet::query()->with('user'),
			columns: ['id', 'mission', 'ships', 'user', 'origin', 'destination', 'resources', 'arrival'],
			sortable: ['id', 'mission'],
			row: Records::fleet(...),
			exact: ['id', 'user_id'],
			scopes: [
				'outbound' => fn(Builder $query) => $query->where('mess', 0),
				'returning' => fn(Builder $query) => $query->where('mess', 1),
				'holding' => fn(Builder $query) => $query->where('mess', 3),
			],
		);
	}

	public function action(Request $request, Fleet $fleet): RedirectResponse
	{
		$data = $request->validate([
			'action' => ['required', Rule::in(['delete', 'accelerate', 'return'])],
		]);

		DB::transaction(function () use ($fleet, $data) {
			$fleet->refreshForUpdate();

			if ($data['action'] === 'delete') {
				$fleet->delete();
				return;
			}

			if ($data['action'] === 'return') {
				FleetService::recall($fleet);
				return;
			}

			$now = now()->addSeconds(5);

			if ($fleet->mess == 1) {
				$fleet->end_date = $now;
			} elseif ($fleet->mess == 3) {
				$returnDuration = max(0, $fleet->end_date->timestamp - $fleet->end_stay->timestamp);

				$fleet->end_stay = $now;
				$fleet->end_date = $now->addSeconds($returnDuration);
			} else {
				$shift = $now->timestamp - $fleet->start_date->timestamp;

				$fleet->start_date = $now;
				$fleet->end_date = $fleet->end_date->addSeconds($shift);

				if ($fleet->end_stay) {
					$fleet->end_stay = $fleet->end_stay->addSeconds($shift);
				}
			}

			$fleet->save();
		});

		return back()->with('admin_notice', __('admin.saved'));
	}
}

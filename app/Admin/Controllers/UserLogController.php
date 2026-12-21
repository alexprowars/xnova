<?php

namespace App\Admin\Controllers;

use App\Admin\Tables\Cell;
use App\Models\Friend;
use App\Models\LogsAttack;
use App\Models\LogsCredit;
use App\Models\LogsIp;
use App\Models\LogsTransfer;
use App\Models\Referal;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserLogController
{
	public function __invoke(Request $request, User $user): Response
	{
		$type = $request->string('type', 'transfers')
			->toString();

		$query = match ($type) {
			'transfers' => LogsTransfer::query()->where(function ($query) use ($user) {
				$query->where('user_id', $user->id)->orWhere('target_id', $user->id);
			}),
			'ips' => LogsIp::query()->where('user_id', $user->id),
			'credits' => LogsCredit::query()->where('user_id', $user->id),
			'attacks' => LogsAttack::query()->where('user_id', $user->id),
			'referrals' => Referal::query()->with('referal')->where('user_id', $user->id),
			'friends' => Friend::query()
				->with(['user', 'friend'])
				->where('active', true)
				->where(function ($query) use ($user) {
					$query->where('user_id', $user->id)->orWhere('friend_id', $user->id);
				}),
			default => abort(404),
		};

		$keys = match ($type) {
			'transfers' => ['id', 'user_id', 'target_id', 'data', 'created_at'],
			'ips' => ['id', 'ip', 'created_at'],
			'credits' => ['id', 'amount', 'type', 'created_at'],
			'attacks' => ['id', 'planet_start', 'planet_end', 'fleet', 'battle_log', 'created_at'],
			'referrals' => ['id', 'referal_id', 'date'],
			'friends' => ['id', 'friend_id', 'created_at'],
		};

		$rows = $query
			->orderByDesc('id')
			->paginate(20)
			->withQueryString()
			->through(function ($record) use ($keys, $type, $user) {
				$row = [];

				foreach ($keys as $key) {
					$row[$key] = Cell::value($record->$key);
				}

				if ($type === 'ips') {
					$row['ip'] = long2ip($record->ip);
				} elseif ($type === 'referrals') {
					$row['referal_id'] = Cell::user($record->referal);
				} elseif ($type === 'friends') {
					$row['friend_id'] = Cell::user(
						$record->user_id === $user->id ? $record->friend : $record->user,
					);
				}

				return $row;
			});

		return Inertia::render('UserLogs', [
			'title' => __('admin.logs') . ' · ' . $user->username,
			'id' => $user->id,
			'type' => $type,
			'resource' => 'users',
			'columns' => $keys,
			'rows' => $rows,
		]);
	}
}

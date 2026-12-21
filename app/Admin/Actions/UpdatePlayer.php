<?php

namespace App\Admin\Actions;

use App\Admin\Access;
use App\Models\LogsCredit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

final class UpdatePlayer
{
	public function handle(User $user, array $data): void
	{
		DB::transaction(function () use ($data, $user) {
			$user->refreshForUpdate();
			Access::authorizeUser($user);

			if (isset($data['roles'])) {
				$roles = Role::query()
					->where('guard_name', 'web')
					->whereIn('id', $data['roles'])
					->lockForUpdate()
					->get();

				foreach ($roles as $role) {
					Access::authorizeRole($role);
				}

				$user->syncRoles($roles);
				unset($data['roles']);
			}

			if (!empty($data['password'])) {
				$data['password'] = Hash::make($data['password']);
			} else {
				unset($data['password']);
			}

			$difference = $data['credits'] - $user->credits;

			$user->fill($data)->save();

			if ($difference != 0) {
				LogsCredit::create(['user_id' => $user->id, 'amount' => $difference, 'type' => 0]);
			}
		});
	}
}

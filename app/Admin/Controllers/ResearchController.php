<?php

namespace App\Admin\Controllers;

use App\Admin\Access;
use App\Engine\Enums\ItemType;
use App\Engine\QueueManager;
use App\Facades\Vars;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ResearchController
{
	public function __invoke(Request $request, User $user, int $entity): RedirectResponse
	{
		Access::authorizeUser($user);

		abort_unless(in_array($entity, Vars::getItemsByType(ItemType::TECH), true), 404);

		$data = $request->validate(['level' => 'required|integer|between:0,1000']);

		DB::transaction(function () use ($user, $entity, $data) {
			$user->refreshForUpdate();
			Access::authorizeUser($user);
			$user->setTech($entity, $data['level']);

			QueueManager::recalculateForUser($user);
		});

		return back()->with('admin_notice', __('admin.saved'));
	}
}

<?php

namespace App\Admin\Middleware;

use App\Admin\Access;
use App\Admin\Tables\Cell;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class AdminInertia extends Middleware
{
	protected $rootView = 'admin';

	private const array PERMISSIONS = [
		'users', 'users-block', 'users-unblock', 'roles', 'alliances', 'ai',
		'planets', 'moons', 'fleets', 'messages', 'mailing', 'content', 'settings',
	];

	// Force a full visit when a redirect crosses the two Vite entry points.
	public function version(Request $request): string
	{
		return 'admin-' . parent::version($request);
	}

	public function share(Request $request): array
	{
		return [
			...parent::share($request),
			'admin' => function () use ($request) {
				$user = $request->user();

				if (!$user || !Access::allows($user, 'panel')) {
					return null;
				}

				return [
					'id' => $user->id,
					'username' => $user->username,
					'portrait' => $user->getPhotoThumbnailUrl() ?: Cell::portrait($user),
					'permissions' => array_values(array_filter(
						self::PERMISSIONS,
						fn(string $permission) => Access::allows($user, $permission),
					)),
					'labels' => __('admin'),
					'notice' => $request->session()->get('admin_notice'),
				];
			},
		];
	}
}

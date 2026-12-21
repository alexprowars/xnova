<?php

use App\Admin\Controllers;
use App\Admin\Middleware\AdminInertia;
use App\Admin\Middleware\RequirePermission;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
	->name('admin.')
	->middleware(['web', 'auth', AdminInertia::class, RequirePermission::class . ':panel'])
	->withoutMiddleware(HandleInertiaRequests::class)
	->group(function () {
		Route::get('/', Controllers\DashboardController::class)->name('dashboard');
		Route::post('locale', Controllers\LocaleController::class)->name('locale');

		Route::middleware(RequirePermission::class . ':settings')->group(function () {
			Route::get('settings', [Controllers\SettingsController::class, 'edit'])->name('settings');
			Route::post('settings', [Controllers\SettingsController::class, 'update'])->name('settings.update');
		});

		// Editing uses POST to support multipart uploads and existing admin URLs.
		$resources = [
			'users' => [Controllers\UserController::class, 'user'],
			'roles' => [Controllers\RoleController::class, 'role'],
			'planets' => [Controllers\PlanetController::class, 'planet'],
			'moons' => [Controllers\MoonController::class, 'planet'],
			'alliances' => [Controllers\AllianceController::class, 'alliance'],
			'ai' => [Controllers\AiController::class, 'ai'],
			'content' => [Controllers\ContentController::class, 'content'],
		];

		foreach ($resources as $resource => [$controller, $parameter]) {
			Route::middleware(RequirePermission::class . ':' . $resource)
				->group(function () use ($resource, $controller, $parameter) {
					Route::resource($resource, $controller)
						->parameters([$resource => $parameter])
						->only(['index', 'create', 'store', 'edit']);

					Route::post($resource . '/{' . $parameter . '}', [$controller, 'update'])
						->whereNumber($parameter)
						->name($resource . '.update');
				});
		}

		foreach (['planets', 'moons'] as $resource) {
			[$controller] = $resources[$resource];

			Route::prefix($resource . '/{planet}')
				->name($resource . '.')
				->where(['planet' => '[0-9]+'])
				->middleware(RequirePermission::class . ':' . $resource)
				->group(function () use ($controller) {
					Route::post('delete', [$controller, 'destroy'])->name('destroy');

					Route::post('buildings/{entity}', [$controller, 'building'])
						->whereNumber('entity')
						->name('building');

					Route::post('queue/{queue}', [$controller, 'queue'])
						->whereNumber('queue')
						->name('queue');
				});
		}

		Route::get('users/{user}/logs', Controllers\UserLogController::class)
			->middleware(RequirePermission::class . ':users')
			->whereNumber('user')
			->name('users.logs');

		Route::post('users/{user}/research/{entity}', Controllers\ResearchController::class)
			->middleware(RequirePermission::class . ':users')
			->whereNumber(['user', 'entity'])
			->name('users.research');

		// The requested operation determines whether users-block, users-unblock or users is required.
		Route::post('users/{user}/actions', Controllers\UserActionController::class)
			->whereNumber('user')
			->name('users.action');

		Route::post('alliances/{alliance}/members/{member}', Controllers\AllianceMemberController::class)
			->middleware(RequirePermission::class . ':alliances')
			->whereNumber(['alliance', 'member'])
			->name('alliances.member');

		Route::middleware(RequirePermission::class . ':fleets')->group(function () {
			Route::get('fleets', [Controllers\FleetController::class, 'index'])->name('fleets.index');
			Route::post('fleets/{fleet}/actions', [Controllers\FleetController::class, 'action'])
				->whereNumber('fleet')
				->name('fleets.action');
		});

		Route::middleware(RequirePermission::class . ':mailing')->group(function () {
			Route::get('messages/mailing', [Controllers\MailingController::class, 'create'])
				->name('messages.mailing');

			Route::post('messages/mailing', [Controllers\MailingController::class, 'store'])
				->name('messages.sendMailing');
		});

		Route::middleware(RequirePermission::class . ':messages')->group(function () {
			Route::get('messages', [Controllers\MessageController::class, 'index'])->name('messages.index');
			Route::get('messages/{message}', [Controllers\MessageController::class, 'show'])
				->whereNumber('message')
				->name('messages.show');
			Route::delete('messages/{message}', [Controllers\MessageController::class, 'destroy'])
				->whereNumber('message')
				->name('messages.destroy');
		});
	});

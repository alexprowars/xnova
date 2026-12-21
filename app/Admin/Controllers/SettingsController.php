<?php

namespace App\Admin\Controllers;

use App\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController
{
	private const array COUNTERS = [
		'lastSettedGalaxyPos', 'lastSettedSystemPos', 'lastSettedPlanetPos',
		'usersTotal', 'usersOnline', 'statUpdate', 'activeUsers', 'activeAlliance',
	];

	public function edit(Settings $settings): Response
	{
		return Inertia::render('Settings', [
			'resource' => 'settings',
			'values' => $settings->toArray(),
		]);
	}

	public function update(Request $request, Settings $settings): RedirectResponse
	{
		$data = $request->validate([
			...array_fill_keys(self::COUNTERS, 'required|integer|min:0|max:2147483647'),
			'globalMessage' => 'nullable|string|max:50000',
		]);

		$settings->fill($data)->save();

		return back()->with('admin_notice', __('admin.saved'));
	}
}

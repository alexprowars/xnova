<?php

namespace App\Admin\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class LocaleController
{
	public function __invoke(Request $request): RedirectResponse
	{
		$data = $request->validate(['locale' => 'required|string|in:ru,en']);

		$request->user()->update($data);
		$request->session()->put('locale', $data['locale']);

		return back();
	}
}

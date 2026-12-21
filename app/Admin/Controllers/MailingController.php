<?php

namespace App\Admin\Controllers;

use App\Engine\Enums\MessageType;
use App\Models\User;
use App\Notifications\SystemMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MailingController
{
	public function create(): Response
	{
		return Inertia::render('Mailing', [
			'resource' => 'mailing',
			'values' => ['subject' => '', 'message' => ''],
		]);
	}

	public function store(Request $request): RedirectResponse
	{
		$data = $request->validate([
			'subject' => 'required|string|max:100',
			'message' => 'required|string|max:50000',
		]);

		User::query()
			->chunkById(200, function ($users) use ($data) {
				foreach ($users as $user) {
					$user->notify(
						new SystemMessage(MessageType::System, e($data['message']), strip_tags($data['subject'])),
					);
				}
			});

		return back()->with('admin_notice', __('admin.sent'));
	}
}

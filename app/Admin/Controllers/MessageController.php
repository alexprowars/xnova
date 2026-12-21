<?php

namespace App\Admin\Controllers;

use App\Admin\Tables\Cell;
use App\Admin\Tables\Listing;
use App\Engine\Enums\MessageType;
use App\Engine\Messages\MessageFactory;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Throwable;

final class MessageController
{
	public function index(Listing $listing): Response
	{
		return $listing->render(
			resource: 'messages',
			query: Message::query()->with('user'),
			columns: ['id', 'user', 'from_id', 'type', 'subject', 'message', 'date'],
			sortable: ['id', 'from_id', 'type', 'date'],
			row: fn(Message $message) => [
				'id' => $message->id,
				'user' => Cell::user($message->user),
				'from_id' => $message->from_id,
				'type' => $message->type->title(),
				'subject' => $message->subject,
				'message' => route('admin.messages.show', $message, false),
				'date' => Cell::value($message->date),
			],
			exact: ['id', 'user_id', 'from_id', 'type'],
			searchable: ['subject'],
			options: [
				'type' => collect(MessageType::cases())->mapWithKeys(fn(MessageType $type) => [
					$type->value => $type->title(),
				]),
			],
		);
	}

	public function show(Message $message): JsonResponse
	{
		$subject = $message->subject ? __($message->subject) : null;

		try {
			$renderer = MessageFactory::get($message->message);

			$subject = $subject ?: $renderer?->getSubject();
			$text = $renderer?->render() ?? '';
		} catch (Throwable $exception) {
			report($exception);
			return response()->json(['message' => __('admin.message_load_failed')], 422);
		}

		return response()->json([
			'subject' => strip_tags($subject ?? ''),
			'text' => $text,
		]);
	}

	public function destroy(Message $message): RedirectResponse
	{
		$message->delete();

		return back()->with('admin_notice', __('admin.saved'));
	}
}

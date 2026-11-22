<?php

namespace App\Http\Controllers;

use App\Engine\Enums\MessageType;
use App\Engine\Messages\MessageFactory;
use App\Exceptions\Exception;
use App\Exceptions\PageException;
use App\Format;
use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageNotification;
use App\Notifications\SystemMessage;
use App\Support\ToastType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;
use Throwable;

class MessagesController extends Controller
{
	public function index(Request $request)
	{
		$types = [1, 2, 3, 4, 5, 6, 15, 99, 100, 101];
		$limits = [5, 10, 25, 50, 100, 200];

		$category = 100;

		if (Session::has('m_cat')) {
			$category = (int) Session::get('m_cat');
		}

		if ($request->query('category')) {
			$category = (int) $request->query('category', 100);
		}

		if (!in_array($category, $types)) {
			$category = 100;
		}

		$limit = 10;

		if (Session::has('m_limit')) {
			$limit = (int) Session::get('m_limit');
		}

		if ($request->query('limit')) {
			$limit = (int) $request->query('limit', 10);
		}

		if (!in_array($limit, $limits)) {
			$limit = 10;
		}

		$page = (int) $request->query('page', 0);

		if ($page <= 0) {
			$page = 1;
		}

		if (!Session::has('m_limit') || Session::get('m_limit') != $limit) {
			Session::put('m_limit', $limit);
		}

		if (!Session::has('m_cat') || Session::get('m_cat') != $category) {
			Session::put('m_cat', $category);
		}

		$result = [];
		$result['limit'] = $limit;
		$result['category'] = $category;

		if ($this->user->messages > 0) {
			$this->user->messages = 0;
			$this->user->update();
		}

		$messages = Message::query()
			->select(['messages.id', 'messages.user_id', 'type', 'date', 'message', 'from_id'])
			->orderByDesc('date');

		if ($category == 101) {
			$messages->addSelect(DB::raw('CONCAT(users.username, \' [\', users.galaxy,\':\', users.system,\':\', users.planet, \']\') as subject'))
				->leftJoin('users', 'users.id', '=', 'user_id')
				->whereBelongsTo($this->user, 'from');
		} else {
			$messages->addSelect('subject')
				->whereBelongsTo($this->user)
				->when(
					$category < 100,
					fn(Builder $query) => $query->where('type', $category),
				);
		}

		$paginator = $messages->paginate($limit, page: $page);

		$items = $paginator->items();
		$result['items'] = [];

		/** @var Message $item */
		foreach ($items as $item) {
			$row = [
				'id' => $item->id,
				'type' => $item->type,
				'date' => $item->date->utc()->toAtomString(),
				'from' => $category == 101 ? $item->user_id : $item->from_id,
				'subject' => $item->subject ? __($item->subject) : null,
				'message' => null,
			];

			$message = MessageFactory::get($item->message);

			if ($message) {
				if (empty($row['subject']) && $subject = $message->getSubject()) {
					$row['subject'] = $subject;
				}

				try {
					$row['message'] = $message->render();
				} catch (Throwable $e) {
					$row['message'] = __('messages.render_failed', ['error' => $e->getMessage()]);
				}
			}

			$result['items'][] = $row;
		}

		$result['pagination'] = [
			'total' => $paginator->total(),
			'limit' => $limit,
			'page' => $paginator->currentPage(),
		];

		return Inertia::render('Messages/List', $result);
	}

	public function write(int $userId, Request $request)
	{
		if (!$userId) {
			throw new PageException(__('messages.mess_no_ownerid'));
		}

		$user = User::find($userId);

		if (!$user) {
			throw new PageException(__('messages.mess_no_owner'));
		}

		$result = [
			'id' => $user->id,
			'to' => $user->username . ' [' . $user->galaxy . ':' . $user->system . ':' . $user->planet . ']',
			'message' => '',
		];

		if ($request->query('quote')) {
			$message = Message::query()
				->whereKey($request->query('quote'))
				->where(function (Builder $query) {
					$query->whereBelongsTo($this->user)
						->orWhereBelongsTo($this->user, 'from');
				})
				->value('message');

			$quotedMessage = $message ? MessageFactory::get($message) : null;

			if ($quotedMessage) {
				$result['message'] = '[quote]' . preg_replace('/<br(\s*)?\/?>/iu', "\n", $quotedMessage->render()) . '[/quote]';
			}
		}

		if ($request->wantsJson()) {
			return response()->json($result, headers: ['Vary' => 'Accept']);
		}

		return Inertia::render('Messages/Write', $result)->toResponse($request)->setVary('Accept', false);
	}

	public function send(int $userId, Request $request)
	{
		$user = User::find($userId);

		if (!$user) {
			throw new Exception(__('messages.mess_no_owner'));
		}

		$message = $request->post('message', '');

		if (empty($message)) {
			throw new Exception(__('messages.mess_no_text'));
		}

		if ($this->user->message_block?->isFuture()) {
			throw new Exception(__('messages.mess_similar'));
		}

		if ($this->user->lvl_minier == 1 && $this->user->lvl_raid == 1 && $this->user->created_at?->addDay()->isFuture()) {
			$lastSend = Message::query()
				->whereBelongsTo($this->user, 'from')
				->where('type', MessageType::User)
				->where('date', '>', now()->subMinute())
				->count();

			if ($lastSend > 0) {
				throw new Exception(__('messages.mess_limit'));
			}
		}

		$similar = Message::query()
			->whereBelongsTo($this->user, 'from')
			->where('type', MessageType::User)
			->where('date', '>', now()->subMinutes(5))
			->orderByDesc('date')
			->first();

		$similarText = $similar?->message['data']['text'] ?? null;

		if (is_string($similarText) && mb_strlen($similarText) < 1000) {
			similar_text($message, $similarText, $sim);

			if ($sim > 80) {
				throw new Exception(__('messages.mess_similar'));
			}
		}

		$message = Format::text($message);
		$message = preg_replace('/ +/', ' ', $message);
		$stopwords = __('messages.stopwords');

		if (is_array($stopwords)) {
			$message = strtr($message, $stopwords);
		}

		$user->notify(new SystemMessage(MessageType::User, $message, $this->user->username_formatted));

		if ($request->wantsJson()) {
			return response()->json(['message' => __('messages.sent')]);
		}

		toast(ToastType::SUCCESS, __('messages.sent'));

		return back();
	}

	public function delete(Request $request): void
	{
		$items = Arr::wrap($request->post('id', []));
		$items = array_map('intval', $items);

		if (empty($items)) {
			throw new Exception(__('messages.none_selected'));
		}

		Message::query()
			->whereKey($items)
			->whereBelongsTo($this->user)
			->delete();
	}

	public function abuse(int $messageId): void
	{
		$message = Message::query()
			->whereKey($messageId)
			->whereBelongsTo($this->user)
			->first();

		if (!$message) {
			throw new Exception(__('messages.not_found'));
		}

		$users = User::query()
			->whereHas('roles')
			->get();

		$messageText = MessageFactory::get($message->message);

		foreach ($users as $user) {
			$user->notify(new MessageNotification(
				$this->user,
				MessageType::User,
				'<span style="color: red">' . $this->user->username . '</span>',
				__('messages.abuse_from') . ' ' . $message->from->username . '<br>' . __('messages.abuse_sent_at') . ' ' . $message->date->format('d-m-Y H:i:s') . '<br>' . __('messages.abuse_text') . ' ' . $messageText->render()
			));
		}
	}
}

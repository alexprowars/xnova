<?php

namespace App\Http\Controllers\Alliance;

use App\Engine\Enums\AllianceAccess;
use App\Engine\Enums\MessageType;
use App\Engine\Messages\Types\AllianceMemberAcceptMessage;
use App\Engine\Messages\Types\AllianceMemberRejectMessage;
use App\Events\Engine\Alliance\AllianceMemberJoined;
use App\Events\Engine\Alliance\MembershipRequestRejected;
use App\Events\Engine\Alliance\MembershipRequestWithdrawn;
use App\Exceptions\PageException;
use App\Http\Controllers\Controller;
use App\Models\AllianceMember;
use App\Models\AllianceRequest;
use App\Notifications\MessageNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AllianceRequestsController extends Controller
{
	use AllianceControllerTrait;

	public function index()
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::CAN_ACCEPT) && !$alliance->canAccess(AllianceAccess::REQUEST_ACCESS)) {
			throw new PageException(__('alliance.denied_access'));
		}

		$result = [];

		$requests = AllianceRequest::query()
			->where('alliance_id', $alliance->id)
			->with('user')
			->orderByDesc('created_at')
			->get();

		foreach ($requests as $item) {
			$result[] = [
				'id' => $item->id,
				'name' => $item->user?->username,
				'message' => nl2br($item->message),
				'date' => $item->created_at->utc()->toAtomString(),
			];
		}

		return Inertia::render('Alliance/Admin/Requests', [
			'items' => $result,
		]);
	}

	public function accept(Request $request)
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::CAN_ACCEPT)) {
			throw new PageException(__('alliance.denied_access'));
		}

		if ($alliance->total_members >= 150) {
			throw new PageException(__('alliance.member_limit'));
		}

		$req = $alliance->requests()
			->where('id', (int) $request->post('id'))
			->first();

		if (!$req) {
			throw new PageException(__('alliance.request_not_found'));
		}

		if (!empty($request->post('message'))) {
			$requestMessage = strip_tags($request->post('message'));
		}

		$user = $req->user;

		DB::transaction(function () use ($user, $alliance) {
			AllianceRequest::query()->whereBelongsTo($user)->delete();
			AllianceMember::query()->whereBelongsTo($user)->delete();

			$alliance->members()->create([
				'user_id' => $user->id,
			]);

			$alliance->increment('total_members');

			$user->alliance_id = $alliance->id;
			$user->alliance_name = $alliance->name;
			$user->save();

			event(new AllianceMemberJoined($user->id, $alliance->id));
		});

		$notification = new MessageNotification(
			$this->user->id,
			MessageType::Alliance,
			$alliance->tag,
			new AllianceMemberAcceptMessage([
				'name' => $alliance->name,
				'message' => $requestMessage ?? null,
			])
		);

		$user->notify($notification);

		return to_route('alliance.members');
	}

	public function reject(Request $request): void
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::CAN_ACCEPT)) {
			throw new PageException(__('alliance.denied_access'));
		}

		$req = $alliance->requests()
			->where('id', (int) $request->post('id'))
			->first();

		if (!$req) {
			throw new PageException(__('alliance.request_not_found'));
		}

		if (!empty($request->post('message'))) {
			$requestMessage = strip_tags($request->post('message'));
		}

		if ($req->delete()) {
			event(new MembershipRequestRejected($req->user_id, $alliance->id, $req->id));
		}

		$notification = new MessageNotification(
			$this->user->id,
			MessageType::Alliance,
			$alliance->tag,
			new AllianceMemberRejectMessage([
				'name' => $alliance->name,
				'message' => $requestMessage ?? null,
			])
		);

		$req->user?->notify($notification);
	}

	public function remove(int $id): void
	{
		if (!$id) {
			throw new PageException(__('alliance.request_id_required'));
		}

		$removed = AllianceRequest::query()
			->whereKey($id)
			->whereBelongsTo($this->user)
			->delete();

		if ($removed) {
			event(new MembershipRequestWithdrawn($this->user->id, $id));
		}
	}
}

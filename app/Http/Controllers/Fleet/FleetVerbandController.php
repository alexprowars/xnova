<?php

namespace App\Http\Controllers\Fleet;

use App\Engine\Enums\MessageType;
use App\Engine\Fleet\MissionType;
use App\Engine\Messages\Types\AcsRequestMessage;
use App\Events\Engine\Fleet\AssaultCreated;
use App\Events\Engine\Fleet\AssaultInvitationSent;
use App\Exceptions\PageException;
use App\Http\Controllers\Controller;
use App\Models\Assault;
use App\Models\Fleet;
use App\Models\Friend;
use App\Models\Planet;
use App\Models\User;
use App\Notifications\SystemMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class FleetVerbandController extends Controller
{
	public function index(int $id)
	{
		$fleet = $this->getFleet($id);

		$assault = $fleet->assault;

		$result = [
			'fleetid' => $fleet->id,
			'assault' => null,
			'items' => [],
		];

		if ($assault) {
			$result['assault'] = $assault->only(['id', 'name', 'fleet_id']);
		}

		if (!$assault) {
			$fleets = Fleet::query()->where('id', $fleet->id)->get();
		} else {
			$fleets = Fleet::query()->whereBelongsTo($assault)->get();
		}

		foreach ($fleets as $item) {
			$result['items'][] = [
				'id' => $item->id,
				'mission' => $item->mission,
				'amount' => $item->entities->getTotal(),
				'units' => $item->entities,
				'start' => [
					...$item->getOriginCoordinates()->toArray(),
					'date' => $item->start_date?->utc()->toAtomString(),
					'name' => $item->user_name,
				],
				'target' => [
					...$item->getDestinationCoordinates()->toArray(),
					'date' => $item->end_date?->utc()->toAtomString(),
					'name' => $item->target_user_name,
				],
			];
		}

		if ($fleet->id == $assault?->fleet_id) {
			$assault->loadMissing(['users', 'users.user']);

			$result['users'] = [];

			foreach ($assault->users as $user) {
				$result['users'][] = $user->user->username;
			}

			$result['alliance'] = [];

			if ($this->user->alliance_id) {
				$allianceUsers = User::query()->where('alliance_id', $this->user->alliance_id)
					->whereNot('id', $this->user->id)
					->get();

				foreach ($allianceUsers as $user) {
					$result['alliance'][] = [
						'id' => $user->id,
						'username' => $user->username,
					];
				}
			}

			$result['friends'] = [];

			$friends = Friend::query()
				->where(function (Builder $query) {
					$query->whereBelongsTo($this->user)
						->orWhereBelongsTo($this->user, 'friend');
				})
				->where('active', true)
				->with(['user', 'friend'])
				->get();

			foreach ($friends as $friend) {
				$user = $friend->user_id == $this->user->id ? $friend->friend : $friend->user;

				$result['friends'][] = $user->only(['id', 'username']);
			}
		}

		return Inertia::render('Fleet/Verband', $result);
	}

	public function create(int $fleetId, Request $request): void
	{
		$fleet = $this->getFleet($fleetId);

		if ($fleet->assault_id) {
			throw new PageException(__('fleet.association_already_set'));
		}

		$data = $request->validate([
			'name' => ['required', 'string', 'min:5', 'max:20', 'regex:/^[a-zA-Zа-яА-Я0-9_.,\-!?* ]+$/u'],
		]);

		try {
			$assault = Assault::create([
				'name' 			=> $data['name'],
				'fleet_id' 		=> $fleet->id,
				'galaxy' 		=> $fleet->end_galaxy,
				'system' 		=> $fleet->end_system,
				'planet' 		=> $fleet->end_planet,
				'planet_type' 	=> $fleet->end_type,
				'user_id' 		=> $this->user->id,
			]);
		} catch (Throwable) {
			throw new PageException(__('fleet.association_creation_failed'));
		}

		$assault->users()->create([
			'user_id' => $this->user->id,
		]);

		$fleet->assault_id = $assault->id;
		$fleet->update();

		event(new AssaultCreated($this->user->id, $assault->id, $fleet->id));
	}

	public function user(int $fleetId, Request $request): void
	{
		$fleet = $this->getFleet($fleetId);

		if (!$fleet->assault_id) {
			throw new PageException(__('fleet.association_not_set'));
		}

		$assault = $fleet->assault;

		if ($assault->fleet_id != $fleet->id) {
			throw new PageException(__('fleet.association_cannot_add_players'));
		}

		$user = null;

		$byUserId = (int) $request->post('user_id', 0);

		if ($byUserId > 0) {
			$user = User::find($request->post('user_id'));
		}

		$byName = trim($request->post('user_name', ''));

		if (!empty($byName)) {
			$user = User::whereUsername($byName)->first();
		}

		if (!$user) {
			throw new PageException(__('fleet.association_player_not_found'));
		}

		$assaultUser = $assault->users()
			->whereBelongsTo($user)
			->first();

		if ($assaultUser) {
			throw new PageException(__('fleet.association_player_already_invited'));
		}

		$assault->users()->create([
			'user_id' => $user->id,
		]);

		$planet = Planet::findByCoordinates($assault->coordinates);

		$message = new AcsRequestMessage([
			'assault' => $assault->name,
			'user' => $this->user->username,
			'planet' => [
				'name' => $planet->name,
				'user' => $planet->user->username,
				...$planet->coordinates->toArray(),
			]
		]);

		$user->notify(new SystemMessage(MessageType::User, $message));

		event(new AssaultInvitationSent($this->user->id, $assault->id, $user->id));
	}

	public function name(int $fleetId, Request $request): void
	{
		$fleet = $this->getFleet($fleetId);

		if (!$fleet->assault_id) {
			throw new PageException(__('fleet.association_not_set'));
		}

		$assault = $fleet->assault;

		if ($assault->fleet_id != $fleet->id) {
			throw new PageException(__('fleet.association_cannot_rename'));
		}

		$name = strip_tags($request->post('name'));

		if (mb_strlen($name) < 5) {
			throw new PageException(__('fleet.association_name_too_short'));
		}

		if (mb_strlen($name) > 20) {
			throw new PageException(__('fleet.association_name_too_long'));
		}

		if (!preg_match("/^[a-zA-Zа-яА-Я0-9_.,\-!?* ]+$/u", $name)) {
			throw new PageException(__('fleet.association_name_invalid_characters'));
		}

		$exist = Assault::where('name', $name)->exists();

		if ($exist) {
			throw new PageException(__('fleet.association_name_taken'));
		}

		$assault->name = $name;
		$assault->save();
	}

	protected function getFleet(int $id): Fleet
	{
		if ($id <= 0) {
			throw new PageException(__('fleet.association_fleet_not_selected'));
		}

		$fleet = Fleet::query()
			->whereBelongsTo($this->user)
			->where('mission', MissionType::Attack)
			->find($id);

		if (!$fleet) {
			throw new PageException(__('fleet.fleet_not_found'));
		}

		if ($fleet->start_date->isPast() || $fleet->end_date->isPast() || $fleet->mess == 1) {
			throw new PageException(__('fleet.fleet_returning'));
		}

		return $fleet;
	}
}

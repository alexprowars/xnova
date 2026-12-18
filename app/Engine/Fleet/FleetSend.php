<?php

namespace App\Engine\Fleet;

use App\Engine\Coordinates;
use App\Engine\Entity\Model\FleetEntityCollection;
use App\Engine\Enums\PlanetType;
use App\Engine\Game;
use App\Events\Engine\Fleet\FleetArrivalRescheduled;
use App\Events\Engine\Fleet\FleetDispatched;
use App\Exceptions\Exception;
use App\Format;
use App\Models\AllianceDiplomacy;
use App\Models\Assault;
use App\Models\Fleet;
use App\Models\Friend;
use App\Models\LogsFleet;
use App\Models\LogsTransfer;
use App\Models\Planet;
use App\Models\Statistic;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use LogicException;

class FleetSend
{
	public private(set) Flight $flight;

	protected ?Planet $targetPlanet = null;
	protected ?Assault $assault = null;
	protected array $fleetArray = [];
	protected array $resources = [];
	protected int $expeditionTime = 0;
	protected int $stayTime = 0;
	protected int $fleetSpeed = 10;
	protected ?AllianceDiplomacy $diplomacy = null;

	public function __construct(protected Planet $planet, protected Coordinates $target, protected MissionType $mission)
	{
	}

	public function setMission(MissionType $mission): void
	{
		$this->mission = $mission;
	}

	public function setFleets(array $fleets): void
	{
		$this->fleetArray = $fleets;
	}

	public function setAssault(Assault $assault): void
	{
		$this->assault = $assault;
	}

	public function setExpeditionTime(int $time): void
	{
		$this->expeditionTime = $time;
	}

	public function setStayTime(int $time): void
	{
		$this->stayTime = $time;
	}

	public function setResources(array $resources): void
	{
		$this->resources = array_map('intval', $resources);
	}

	public function setFleetSpeed(int $value): void
	{
		$this->fleetSpeed = $value;
	}

	protected function verify(int $flyingFleets): void
	{
		$maxPlanetPosition = (int) config('game.maxPlanetInSystem');

		if ($this->mission == MissionType::Expedition) {
			$maxPlanetPosition++;
		}

		if ($this->target->getGalaxy() > (int) config('game.maxGalaxyInWorld') || $this->target->getGalaxy() < 1) {
			throw new Exception(__('fleet.invalid_galaxy'));
		} elseif ($this->target->getSystem() > (int) config('game.maxSystemInGalaxy') || $this->target->getSystem() < 1) {
			throw new Exception(__('fleet.invalid_system'));
		} elseif ($this->target->getPlanet() > $maxPlanetPosition || $this->target->getPlanet() < 1) {
			throw new Exception(__('fleet.invalid_planet'));
		} elseif (!in_array($this->target->getType(), PlanetType::cases())) {
			throw new Exception(__('fleet.unknown_planet_type'));
		}

		if (in_array($this->mission, [MissionType::Attack, MissionType::Assault, MissionType::Spy, MissionType::Destruction]) && config('game.disableAttacks', 0) > 0 && now()->timestamp < config('game.disableAttacks', 0)) {
			throw new Exception(__('fleet.attacks_disabled', [
				'date' => Game::datezone(__('fleet.attacks_resume_date_format'), config('game.disableAttacks', 0)),
			]));
		}

		if (!in_array($this->fleetSpeed, [10, 9, 8, 7, 6, 5, 4, 3, 2, 1])) {
			throw new Exception(__('fleet.cheat_speed'));
		}

		if (empty(array_filter($this->fleetArray))) {
			throw new Exception(__('fleet.not_enough_ships'));
		}

		foreach ($this->fleetArray as $ShipId => $count) {
			if ($count > $this->planet->getLevel($ShipId)) {
				throw new Exception(__('fleet.not_enough_ships'));
			}
		}

		$maxFleets = 1 + $this->planet->user->getTechLevel('computer');

		if ($this->planet->user->officier_admiral?->isFuture()) {
			$maxFleets += 2;
		}

		if ($maxFleets <= $flyingFleets) {
			throw new Exception(__('fleet.no_free_slots'));
		}

		if ($this->planet->coordinates->isSame($this->target)) {
			throw new Exception(__('fleet.same_planet'));
		}

		if ($this->mission != MissionType::Expedition) {
			if (!$this->targetPlanet && $this->mission != MissionType::Colonization && $this->mission != MissionType::CreateBase) {
				throw new Exception(__('fleet.target_planet_not_found', $this->target->toArray()));
			} elseif ($this->mission == MissionType::Destruction && !$this->targetPlanet) {
				throw new Exception(__('fleet.target_planet_not_found', $this->target->toArray()));
			} elseif (!$this->targetPlanet && $this->mission == MissionType::Colonization && $this->target->getType() != PlanetType::PLANET) {
				throw new Exception(__('fleet.colonization_planet_only'));
			}
		} else {
			if ($this->planet->user->getTechLevel('expedition') > 0) {
				$ExpeditionEnCours = Fleet::query()
					->whereBelongsTo($this->planet->user)
					->where('mission', MissionType::Expedition)
					->count();

				$MaxExpedition = 1 + floor($this->planet->user->getTechLevel('expedition') / 3);
			} else {
				$MaxExpedition = 0;
				$ExpeditionEnCours = 0;
			}

			if (!$this->planet->user->getTechLevel('expedition')) {
				throw new Exception(__('fleet.expedition_technology_required'));
			} elseif ($ExpeditionEnCours >= $MaxExpedition) {
				throw new Exception(__('fleet.expedition_limit_reached'));
			}

			if ($this->expeditionTime <= 0 || $this->expeditionTime > (round($this->planet->user->getTechLevel('expedition') / 2) + 1)) {
				throw new Exception(__('fleet.invalid_expedition_time'));
			}
		}

		$mission = MissionFactory::getMission($this->mission);

		if (!$mission::isMissionPossible(
			$this->planet,
			$this->target,
			$this->targetPlanet,
			$this->fleetArray,
			$this->assault !== null,
		)) {
			throw new Exception(__('fleet.mission_not_possible'));
		}

		if ($this->mission === MissionType::Recycling
			&& (!$this->targetPlanet || ($this->targetPlanet->debris_metal <= 0 && $this->targetPlanet->debris_crystal <= 0))) {
			throw new Exception(__('fleet.no_debris'));
		}

		if ($this->targetPlanet) {
			$targerUser = $this->targetPlanet->user;

			if (!$targerUser) {
				if ($this->mission == MissionType::Recycling) {
					// Поле обломков может существовать без владельца планеты.
					return;
				}

				throw new Exception(__('fleet.unknown_target_user', ['user_id' => $this->targetPlanet->user_id]));
			}
		} else {
			$targerUser = $this->planet->user;
		}

		if (($targerUser->roles->isNotEmpty() && $this->planet->user->roles->isEmpty()) && ($this->mission != MissionType::Stay && $this->mission != MissionType::Transport)) {
			throw new Exception(__('fleet.player_attack_forbidden'));
		}

		if ($targerUser->isVacation() && $this->mission != MissionType::Recycling && !$this->planet->user->isAdmin()) {
			throw new Exception(__('fleet.vacation_pla'));
		}

		if ($this->planet->user->alliance_id && $targerUser->alliance_id && in_array($this->mission, [MissionType::Attack, MissionType::Assault, MissionType::StayAlly])) {
			$this->diplomacy = AllianceDiplomacy::query()
				->where('alliance_id', $targerUser->alliance_id)
				->where('diplomacy_id', $this->planet->user->alliance_id)
				->where('status', 1)
				->first();

			if (in_array($this->mission, [MissionType::Attack, MissionType::Assault]) && $this->diplomacy && $this->diplomacy->type < 3) {
				throw new Exception(__('fleet.alliance_peace'));
			}
		}

		$protection = (int) config('game.noobprotection') > 0;

		if ($protection && $this->targetPlanet && in_array($this->mission, [MissionType::Attack, MissionType::Assault, MissionType::StayAlly, MissionType::Spy, MissionType::Destruction]) && ($this->planet->user->roles->isEmpty() || $this->planet->user->hasExactRoles('operator'))) {
			$protectionPoints = (int) config('game.noobprotectionPoints');
			$protectionFactor = (int) config('game.noobprotectionFactor');

			if ($protectionPoints <= 0) {
				$protection = false;
			}

			if ($targerUser->onlinetime->diffInDays() > 7 || $targerUser->blocked_at) {
				$protection = false;
			}

			if ($this->mission == MissionType::StayAlly && $targerUser->alliance_id == $this->planet->user->alliance_id) {
				$protection = false;
			}

			if ($protection) {
				$points = Statistic::query()
					->where('stat_type', 1)
					->where('stat_code', 1)
					->whereIn('user_id', [$this->planet->user_id, $targerUser->id])
					->pluck('total_points', 'user_id');
				$senderPoints = $points[$this->planet->user_id] ?? 0;
				$targetPoints = $points[$targerUser->id] ?? 0;

				if ($targetPoints < $protectionPoints) {
					throw new Exception(__('fleet.noob_mess_n'));
				}

				if ($protectionFactor && $senderPoints > $targetPoints * $protectionFactor) {
					throw new Exception(__('fleet.player_too_weak'));
				}
			}
		}

		if ($this->mission == MissionType::Transport && array_sum($this->resources) < 1) {
			throw new Exception(__('fleet.no_transport_resources'));
		}

		if ($this->mission != MissionType::Expedition) {
			if (!$this->targetPlanet && $this->mission->value < 7) {
				throw new Exception(__('fleet.planet_does_not_exist'));
			}

			if ($this->targetPlanet && ($this->mission == MissionType::Colonization || $this->mission == MissionType::CreateBase)) {
				throw new Exception(__('fleet.position_occupied'));
			}

			$isOwnPlanet = $this->targetPlanet && $this->targetPlanet->user_id == $this->planet->user_id;

			if ($this->mission == MissionType::StayAlly) {
				if (!$isOwnPlanet && $this->targetPlanet->getLevel('ally_deposit') == 0) {
					throw new Exception(__('fleet.alliance_depot_required'));
				}

				$isSameAlliance = $this->planet->user->alliance_id && $targerUser->alliance_id == $this->planet->user->alliance_id;
				$isFriends = Friend::hasFriends($this->planet->user, $targerUser);

				if (!$isOwnPlanet && !$isSameAlliance && !$isFriends && (!$this->diplomacy || $this->diplomacy->type != 2)) {
					throw new Exception(__('fleet.cannot_defend_enemy'));
				}
			}

			if ($isOwnPlanet && ($this->mission == MissionType::Attack || $this->mission == MissionType::Assault)) {
				throw new Exception(__('fleet.cannot_attack_self'));
			}

			if ($isOwnPlanet && $this->mission == MissionType::Spy) {
				throw new Exception(__('fleet.cannot_spy_self'));
			}
		}
	}

	public function send(): Fleet
	{
		return DB::transaction(function (): Fleet {
			$user = User::query()
				->lockForUpdate()
				->findOrFail($this->planet->user->id);

			$ownerId = $this->planet->user_id;

			$this->planet->refreshForUpdate();

			if ($this->planet->trashed() || $this->planet->user_id != $ownerId) {
				throw new Exception(__('fleet.origin_planet_unavailable'));
			}

			$this->planet->setRelation('user', $user);
			$this->planet->setRelation('entities', $this->planet->entities()->lockForUpdate()->get());

			$this->planet->getProduction()->reset();

			return $this->sendLocked();
		});
	}

	public function sendLocked(?Closure $validate = null, ?float $maxDuration = null): ?Fleet
	{
		if (!$this->planet->getConnection()->transactionLevel()) {
			throw new LogicException('Sending a fleet requires an active transaction.');
		}

		$flyingFleets = Fleet::query()->whereBelongsTo($this->planet->user)->count();

		if ($validate && !$validate($flyingFleets)) {
			return null;
		}

		$this->planet->getProduction()
			->update(true);

		$position = new Coordinates(
			$this->target->getGalaxy(),
			$this->target->getSystem(),
			$this->target->getPlanet()
		);

		$types = $this->target->getType() === PlanetType::DEBRIS
			? [PlanetType::PLANET, PlanetType::MILITARY_BASE]
			: [$this->target->getType()];

		$this->targetPlanet = Planet::query()
			->coordinates($position)
			->whereIn('planet_type', $types)
			->first();

		$this->verify($flyingFleets);

		$fleet = new Fleet();

		$fleetCollection = FleetCollection::createFromArray($this->fleetArray, $this->planet);

		$this->flight = $fleetCollection->calculateFlight($this->planet->coordinates, $this->target, $this->fleetSpeed);
		$duration = $this->flight->duration;
		$consumption = $this->flight->fuel;

		if ($maxDuration !== null && $duration > $maxDuration) {
			return null;
		}

		$fleetGroupTime = null;

		if ($this->assault) {
			// Вычисляем время самого медленного флота в совместной атаке
			$assaultFleets = Fleet::query()
				->where('assault_id', $this->assault->id)
				->get(['id', 'start_date', 'end_date']);

			$fleetGroupTime = now()->toImmutable()->addSeconds($duration);
			$arrr = [];

			foreach ($assaultFleets as $i => $flt) {
				if ($flt->start_date->greaterThan($fleetGroupTime)) {
					$fleetGroupTime = $flt->start_date;
				}

				$arrr[$i]['id'] = $flt->id;
				$arrr[$i]['start'] = $flt->start_date;
				$arrr[$i]['end'] = $flt->end_date;
			}
		}

		if ($fleetGroupTime) {
			$fleet->start_date = $fleetGroupTime;
		} else {
			$fleet->start_date = now()->toImmutable()->addSeconds($duration);
		}

		if ($this->mission == MissionType::Expedition) {
			$StayDuration = $this->expeditionTime * 3600;
			$StayTime = $fleet->start_date->addSeconds($StayDuration);
		} else {
			$StayDuration = 0;
			$StayTime = null;
		}

		$fleetStorage = $this->flight->capacity;

		$TransMetal = max(0, (int) ($this->resources['metal'] ?? 0));
		$TransCrystal = max(0, (int) ($this->resources['crystal'] ?? 0));
		$TransDeuterium = max(0, (int) ($this->resources['deuterium'] ?? 0));

		$storageNeeded = $TransMetal + $TransCrystal + $TransDeuterium;

		$totalFleetCons = 0;

		if ($this->mission == MissionType::StayAlly) {
			if (!in_array($this->stayTime, [0, 1, 2, 4, 8, 16, 32])) {
				$this->stayTime = 0;
			}

			$fleetStayConsumption = $fleetCollection->getStayConsumption();

			$fleetStayAll = $fleetStayConsumption * $this->stayTime;

			if ($fleetStayAll >= ($this->planet->deuterium - $TransDeuterium)) {
				$totalFleetCons = $this->planet->deuterium - $TransDeuterium;
			} else {
				$totalFleetCons = $fleetStayAll;
			}

			if ($fleetStorage < $totalFleetCons) {
				$totalFleetCons = $fleetStorage;
			}

			$FleetStayTime = round(($totalFleetCons / $fleetStayConsumption) * 3600);

			$StayDuration = $FleetStayTime;
			$StayTime = $fleet->start_date->getTimestamp() + $FleetStayTime;
		}

		if ($fleetGroupTime) {
			$fleet->end_date = $fleetGroupTime->addSeconds($StayDuration + $duration);
		} else {
			$fleet->end_date = now()->toImmutable()->addSeconds($StayDuration + (2 * $duration));
		}

		$hasResources = $this->planet->metal >= $TransMetal &&
			$this->planet->crystal >= $TransCrystal &&
			($this->planet->deuterium - ($consumption + $totalFleetCons)) >= $TransDeuterium;

		if ($this->planet->deuterium < $consumption) {
			throw new Exception(__('fleet.not_enough_fuel', ['amount' => $consumption - $this->planet->deuterium]));
		}

		if (!$hasResources) {
			throw new Exception(__('fleet.noressources') . Format::number($consumption));
		}

		$storageNeeded += $totalFleetCons;

		if ($storageNeeded > $fleetStorage) {
			throw new Exception(__('fleet.nostoragespa') . Format::number($storageNeeded - $fleetStorage));
		}

		if ($this->assault && $fleetGroupTime && !empty($arrr)) {
			foreach ($arrr as $row) {
				$participant = Fleet::findOrFail($row['id']);
				$participant->update([
					'start_date' => $fleetGroupTime,
					'end_date' => $fleetGroupTime->addSeconds($row['end']->timestamp - $row['start']->timestamp),
					'updated_at' => $fleetGroupTime,
				]);

				if ($participant->wasChanged('start_date')) {
					event(new FleetArrivalRescheduled($participant));
				}
			}
		}

		if ($this->mission == MissionType::Transport && $this->targetPlanet->user_id != $this->planet->user->id) {
			if ($this->targetPlanet->user->onlinetime->lessThan(now()->subDays(7))) {
				throw new Exception(__('fleet.transport_inactive_player'));
			}

			$cnt = LogsTransfer::query()
				->whereBelongsTo($this->planet->user)
				->whereBelongsTo($this->targetPlanet->user, 'target')
				->where('created_at', '>', now()->subDays(7))
				->count();

			if ($cnt >= 3) {
				throw new Exception(__('fleet.transport_weekly_limit'));
			}

			if (config('game.transportDailyLimitEnabled') && !$this->planet->user->isAdmin()) {
				$cnt = LogsTransfer::query()
					->whereBelongsTo($this->planet->user)
					->whereBelongsTo($this->targetPlanet->user, 'target')
					->where('created_at', '>', now()->subDay())
					->count();

				if ($cnt > 0) {
					throw new Exception(__('fleet.transport_daily_limit'));
				}
			}

			LogsTransfer::create([
				'user_id' => $this->planet->user->id,
				'data' => [
					'planet' => $this->planet->coordinates->toArray(),
					'target' => $this->target->toArray(),
					'fleet' => $this->fleetArray,
					'resources' => ['metal' => $TransMetal, 'crystal' => $TransCrystal, 'deuterium' => $TransDeuterium],
				],
				'target_id' => $this->targetPlanet->user_id,
			]);
		}

		// Баш контроль
		if ($this->mission == MissionType::Attack && !$this->planet->user->isAdmin()) {
			$log = LogsFleet::query()->where('s_id', $this->planet->user->id)
				->where('mission', MissionType::Attack)
				->where('e_galaxy', $this->targetPlanet->galaxy)
				->where('e_system', $this->targetPlanet->system)
				->where('e_planet', $this->targetPlanet->planet)
				->where('created_at', '>=', now()->startOfDay())
				->first();

			if ($log && $log->amount > 2 && (!$this->diplomacy || $this->diplomacy->type != 3)) {
				throw new Exception(__('fleet.attack_limit_reached'));
			}

			if ($log) {
				$log->increment('amount');
			} else {
				LogsFleet::create([
					'mission' => MissionType::Attack,
					'amount' => 1,
					's_id' => $this->planet->user->id,
					's_galaxy' => $this->planet->galaxy,
					's_system' => $this->planet->system,
					's_planet' => $this->planet->planet,
					'e_id' => $this->targetPlanet->user_id,
					'e_galaxy' => $this->targetPlanet->galaxy,
					'e_system' => $this->targetPlanet->system,
					'e_planet' => $this->targetPlanet->planet,
				]);
			}
		}

		if ($this->mission == MissionType::Attack) {
			$rounds = max(min(10, 6), 6);
		} else {
			$rounds = 0;
		}

		$fleet->fill([
			'user_id' 				=> $this->planet->user->id,
			'user_name' 			=> $this->planet->name,
			'mission' 				=> $this->mission,
			'entities' 				=> FleetEntityCollection::createFromArray($this->fleetArray),
			'start_galaxy' 			=> $this->planet->galaxy,
			'start_system' 			=> $this->planet->system,
			'start_planet' 			=> $this->planet->planet,
			'start_type' 			=> $this->planet->planet_type,
			'end_stay' 				=> $StayTime ?: null,
			'end_galaxy' 			=> $this->target->getGalaxy(),
			'end_system' 			=> $this->target->getSystem(),
			'end_planet' 			=> $this->target->getPlanet(),
			'end_type' 				=> $this->target->getType(),
			'resource_metal' 		=> $TransMetal,
			'resource_crystal' 		=> $TransCrystal,
			'resource_deuterium' 	=> $TransDeuterium,
			'target_user_id' 		=> $this->targetPlanet?->user_id,
			'target_user_name' 		=> $this->targetPlanet->name ?? '',
			'assault_id' 			=> $this->assault->id ?? null,
			'rounds' 				=> $rounds,
			'updated_at' 			=> $fleet->start_date,
		]);

		$this->planet->updateAmounts(array_map(fn(int $count) => -$count, $this->fleetArray), true);

		$fleet->save();

		$this->planet->metal 		-= $TransMetal;
		$this->planet->crystal 		-= $TransCrystal;
		$this->planet->deuterium 	-= $TransDeuterium + $consumption + $totalFleetCons;
		$this->planet->update();

		event(new FleetDispatched($fleet));

		return $fleet;
	}
}

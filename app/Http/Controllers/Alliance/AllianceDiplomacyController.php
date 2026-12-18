<?php

namespace App\Http\Controllers\Alliance;

use App\Engine\Enums\AllianceAccess;
use App\Events\Engine\Alliance\DiplomaticAgreementAccepted;
use App\Events\Engine\Alliance\DiplomaticAgreementProposed;
use App\Events\Engine\Alliance\DiplomaticAgreementRemoved;
use App\Exceptions\PageException;
use App\Http\Controllers\Controller;
use App\Models\Alliance;
use App\Models\AllianceDiplomacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AllianceDiplomacyController extends Controller
{
	use AllianceControllerTrait;

	public function index()
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::DIPLOMACY_ACCESS)) {
			throw new PageException(__('alliance.denied_access'));
		}

		$parse['DText'] = $parse['DMyQuery'] = $parse['DQuery'] = [];

		$dp = DB::select("SELECT ad.*, a.name FROM alliances_diplomacies ad, alliances a WHERE a.id = ad.diplomacy_id AND ad.alliance_id = '" . $alliance->id . "'");

		foreach ($dp as $diplo) {
			if ($diplo->status == 0) {
				if ($diplo->primary == 1) {
					$parse['DMyQuery'][] = (array) $diplo;
				} else {
					$parse['DQuery'][] = (array) $diplo;
				}
			} else {
				$parse['DText'][] = (array) $diplo;
			}
		}

		$parse['items'] = [];

		$alliances = Alliance::query()->whereNot('id', $this->user->alliance_id)
			->where('total_members', '>', 0)
			->get();

		foreach ($alliances as $ally) {
			$parse['items'][] = $ally->only(['id', 'name', 'tag']);
		}

		return Inertia::render('Alliance/Diplomacy', $parse);
	}

	public function accept(Request $request): void
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::DIPLOMACY_ACCESS)) {
			throw new PageException(__('alliance.denied_access'));
		}

		$item = $alliance->diplomacy()->where('id', (int) $request->input('id'))
			->where('primary', 0)
			->first();

		if (!$item) {
			throw new PageException(__('alliance.invalid_parameters'));
		}

		AllianceDiplomacy::query()->where('alliance_id', $item->alliance_id)
			->where('diplomacy_id', $item->diplomacy_id)
			->update(['status' => 1]);

		AllianceDiplomacy::query()->where('alliance_id', $item->diplomacy_id)
			->where('diplomacy_id', $item->alliance_id)
			->update(['status' => 1]);

		if (!$item->status) {
			event(new DiplomaticAgreementAccepted($item->alliance_id, $item->diplomacy_id, $item->type));
		}
	}

	public function reject(Request $request): void
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::DIPLOMACY_ACCESS)) {
			throw new PageException(__('alliance.denied_access'));
		}

		$item = $alliance->diplomacy()->where('id', (int) $request->input('id'))
			->first();

		if (!$item) {
			throw new PageException(__('alliance.invalid_parameters'));
		}

		AllianceDiplomacy::query()->where('alliance_id', $item->alliance_id)
			->where('diplomacy_id', $item->diplomacy_id)
			->delete();

		AllianceDiplomacy::query()->where('alliance_id', $item->diplomacy_id)
			->where('diplomacy_id', $item->alliance_id)
			->delete();

		event(new DiplomaticAgreementRemoved(
			$item->alliance_id,
			$item->diplomacy_id,
			$item->type,
			(bool) $item->status,
		));
	}

	public function create(Request $request): void
	{
		$alliance = $this->getAlliance();

		if ($alliance->user_id != $this->user->id && !$alliance->canAccess(AllianceAccess::DIPLOMACY_ACCESS)) {
			throw new PageException(__('alliance.denied_access'));
		}

		$stts = (int) $request->post('status', 0);
		$ally = Alliance::find((int) $request->post('alliance'));

		if (!$ally) {
			throw new PageException(__('alliance.invalid_parameters'));
		}

		if ($ally->id == $alliance->id) {
			throw new PageException(__('alliance.own_alliance_agreement'));
		}

		$ad = $alliance->diplomacy()
			->where('diplomacy_id', $ally->id)
			->count();

		if ($ad) {
			throw new PageException(__('alliance.agreement_exists'));
		}

		if ($stts < 0 || $stts > 3) {
			$stts = 0;
		}

		$alliance->diplomacy()->create([
			'diplomacy_id' => $ally->id,
			'type' => $stts,
			'status' => 0,
			'primary' => 1,
		]);

		$ally->diplomacy()->create([
			'diplomacy_id' => $alliance->id,
			'type' => $stts,
			'status' => 0,
			'primary' => 0,
		]);

		event(new DiplomaticAgreementProposed($alliance->id, $ally->id, $stts));
	}
}

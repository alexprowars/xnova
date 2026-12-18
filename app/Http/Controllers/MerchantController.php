<?php

namespace App\Http\Controllers;

use App\Engine\Game;
use App\Events\Engine\Economy\ResourcesExchanged;
use App\Exceptions\Exception;
use App\Facades\Vars;
use App\Support\ToastType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MerchantController extends Controller
{
	public function index()
	{
		return Inertia::render('Merchant', [
			'rate' => Game::getMerchantExchangeRate(),
		]);
	}

	public function exchange(Request $request)
	{
		$metal = (int) $request->post('metal', 0);
		$crystal = (int) $request->post('crystal', 0);
		$deuterium = (int) $request->post('deuterium', 0);

		if ($metal < 0 || $crystal < 0 || $deuterium < 0) {
			throw new Exception(__('main.merchant_invalid_amount'));
		}

		$type = trim($request->post('type'));

		if (!in_array($type, Vars::getResources())) {
			throw new Exception(__('main.merchant_resource_not_found'));
		}

		$exchangeRate = Game::getMerchantExchangeRate();

		$exchange = 0;

		foreach (Vars::getResources() as $res) {
			if ($res != $type) {
				$exchange += $$res * ($exchangeRate[$res] / $exchangeRate[$type]);
			}
		}

		if ($exchange <= 0) {
			throw new Exception(__('main.merchant_exchange_invalid_amount'));
		}

		DB::transaction(function () use ($type, $exchange, $metal, $crystal, $deuterium) {
			$this->user->refreshForUpdate();

			if ($this->user->credits <= 0) {
				throw new Exception(__('main.merchant_insufficient_credits'));
			}

			$this->planet->refreshForUpdate();
			$this->planet->setRelation('user', $this->user);
			$this->planet->getProduction()->reset();

			if ($this->planet->{$type} < $exchange) {
				throw new Exception(__('main.merchant_insufficient_resources'));
			}

			$this->planet->{$type} -= $exchange;

			$received = [];

			foreach (Vars::getResources() as $res) {
				if ($res != $type) {
					$this->planet->{$res} += $$res;
					$received[$res] = $$res;
				}
			}

			$this->planet->update();

			$this->user->credits -= 1;
			$this->user->update();

			$quest = $this->user->quests()
				->where('quest_id', 6)
				->where('finish', false)
				->where('stage', 0)
				->first();

			if ($quest) {
				$quest->stage = 1;
				$quest->save();
			}

			event(new ResourcesExchanged(
				$this->user->id,
				$this->planet->id,
				$type,
				$exchange,
				$received,
			));
		});

		toast(ToastType::SUCCESS, __('main.merchant_exchange_success', ['amount' => $exchange, 'resource' => __('main.res.' . $type)]));
	}
}

<?php

namespace App\Admin\Requests;

use App\Admin\Access;
use App\Facades\Vars;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PlayerRequest extends FormRequest
{
	public function authorize(): bool
	{
		$player = $this->route('user');

		return !$player || Access::canManageUser($this->user(), $player);
	}

	public function rules(): array
	{
		$player = $this->route('user');
		$rules = [
			'username' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Zа-яА-Я0-9_.,\-!?* ]+$/u'],
			'email' => ['required', 'email', 'max:50', Rule::unique('users')->ignore($player?->id)],
			'password' => [$player ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
		];

		if (!$player) {
			return $rules;
		}

		$rules += [
			'race' => 'required|integer|between:0,4',
			'sex' => 'required|integer|between:0,2',
			'locale' => 'required|in:ru,en',
			'credits' => 'required|integer|min:0|max:2147483647',
			'avatar' => 'required|integer|between:0,8',
			'about' => 'nullable|string|max:10000',
		];

		foreach (Vars::getOfficiers() as $code) {
			$rules['officier_' . $code] = 'nullable|date';
		}

		if (Access::allows($this->user(), 'roles')) {
			$rules['roles'] = 'present|array';
			$rules['roles.*'] = ['integer', 'distinct', Rule::exists('roles', 'id')->where('guard_name', 'web')];
		}

		return $rules;
	}
}

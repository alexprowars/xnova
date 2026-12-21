<?php

namespace App\Admin\Controllers;

use App\Admin\Access;
use App\Admin\Tables\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class RoleController
{
	public function index(Listing $listing): Response
	{
		return $listing->render(
			resource: 'roles',
			query: Role::query()->with('permissions')->withCount('permissions'),
			columns: ['id', 'name', 'guard_name', 'permissions_count'],
			sortable: ['id', 'name', 'guard_name', 'permissions_count'],
			row: fn(Role $role) => [
				...$role->only(['id', 'name', 'guard_name', 'permissions_count']),
				'editable' => Access::canManageRole(auth()->user(), $role),
			],
			exact: ['id'],
			searchable: ['name'],
		);
	}

	public function create(): Response
	{
		return $this->form(new Role());
	}

	public function edit(Role $role): Response
	{
		Access::authorizeRole($role);

		return $this->form($role);
	}

	private function form(Role $role): Response
	{
		$permissions = Permission::query()
			->orderBy('name')
			->get()
			->filter(fn(Permission $permission) => Access::canGrantPermission(auth()->user(), $permission))
			->groupBy('guard_name')
			->map(fn($group) => $group->pluck('name', 'id'));

		return Inertia::render('Role', [
			'resource' => 'roles',
			'id' => $role->id,
			'title' => $role->name,
			'values' => [
				'name' => $role->name ?? '',
				'guard_name' => $role->guard_name ?? 'web',
				'permissions' => $role->permissions->pluck('id'),
			],
			'permissions' => $permissions,
		]);
	}

	public function store(Request $request): RedirectResponse
	{
		return $this->update($request, new Role());
	}

	public function update(Request $request, Role $role): RedirectResponse
	{
		Access::authorizeRole($role);

		$data = $request->validate([
			'name' => [
				'required',
				'string',
				'max:255',
				Rule::unique('roles')->where('guard_name', $request->input('guard_name'))->ignore($role->id),
			],
			'guard_name' => ['required', Rule::in(['web', 'api'])],
			'permissions' => ['present', 'array'],
			'permissions.*' => [
				'integer',
				'distinct',
				Rule::exists('permissions', 'id')->where('guard_name', $request->input('guard_name')),
			],
		]);

		if ($role->exists && $role->guard_name !== $data['guard_name']) {
			throw ValidationException::withMessages([
				'guard_name' => __('admin.guard_immutable'),
			]);
		}

		DB::transaction(function () use ($role, $data) {
			if ($role->exists) {
				$role->refreshForUpdate();
				Access::authorizeRole($role);
			}

			$permissions = Permission::query()
				->whereIn('id', $data['permissions'])
				->get();

			foreach ($permissions as $permission) {
				abort_unless(Access::canGrantPermission(auth()->user(), $permission), 403);
			}

			unset($data['permissions']);

			$role->fill($data);
			Access::authorizeRole($role);
			$role->save();
			$role->syncPermissions($permissions);
		});

		return to_route('admin.roles.edit', $role)->with('admin_notice', __('admin.saved'));
	}
}

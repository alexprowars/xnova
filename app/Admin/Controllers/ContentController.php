<?php

namespace App\Admin\Controllers;

use App\Admin\Tables\Listing;
use App\Models\Content;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ContentController
{
	private const array FIELDS = ['alias', 'title_ru', 'html_ru', 'title_en', 'html_en'];

	public function index(Listing $listing): Response
	{
		$columns = ['id', 'alias', 'title_ru', 'title_en'];

		return $listing->render(
			resource: 'content',
			query: Content::query()->select($columns),
			columns: $columns,
			sortable: $columns,
			row: fn(Content $content) => $content->only($columns),
			exact: ['id'],
			searchable: ['alias', 'title_ru', 'title_en'],
		);
	}

	public function create(): Response
	{
		return $this->edit(new Content());
	}

	public function edit(Content $content): Response
	{
		return Inertia::render('Content', [
			'resource' => 'content',
			'id' => $content->id,
			'title' => $content->alias,
			'values' => $content->only(self::FIELDS),
		]);
	}

	public function store(Request $request): RedirectResponse
	{
		return $this->update($request, new Content());
	}

	public function update(Request $request, Content $content): RedirectResponse
	{
		$data = $request->validate([
			'alias' => ['required', 'alpha_dash', 'max:100', Rule::unique('contents')->ignore($content->id)],
			'title_ru' => 'required|string|max:150',
			'title_en' => 'nullable|string|max:150',
			'html_ru' => 'required|string|max:16000',
			'html_en' => 'nullable|string|max:16000',
		]);

		$content->fill($data)
			->save();

		return to_route('admin.content.edit', $content)->with(
			'admin_notice',
			__('admin.saved'),
		);
	}
}

<?php

namespace App\Admin\Tables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class Listing
{
	public function __construct(private Request $request)
	{
	}

	/**
	 * @param list<string> $columns
	 * @param list<string> $sortable
	 * @param list<string> $exact Numeric filters such as IDs and coordinates.
	 * @param list<string> $searchable Text fields available individually and in the combined search.
	 * @param array<string, callable(Builder): mixed> $scopes
	 */
	public function render(
		string $resource,
		Builder $query,
		array $columns,
		array $sortable,
		callable $row,
		array $exact = [],
		array $searchable = [],
		array $scopes = [],
		array $options = [],
		?callable $metrics = null,
	): Response {
		$filters = [...$exact, ...$searchable];
		$values = [];

		foreach ($filters as $key) {
			$value = $this->input($key);

			if ($value === '') {
				continue;
			}

			$values[$key] = $value;

			if (in_array($key, $exact, true)) {
				$query->where($key, $value);
			} else {
				$query->whereLike($key, '%' . $value . '%');
			}
		}

		$search = $this->input('q');

		if ($search !== '' && !empty($searchable)) {
			$values['q'] = $search;

			$query->where(function (Builder $query) use ($search, $searchable) {
				foreach ($searchable as $column) {
					$query->orWhereLike($column, '%' . $search . '%');
				}

				if (ctype_digit($search)) {
					$query->orWhere('id', $search);
				}
			});
		}

		$counts = $metrics ? $metrics(clone $query) : [];
		$scope = $this->input('scope');

		if (isset($scopes[$scope])) {
			$scopes[$scope]($query);
			$values['scope'] = $scope;
		}

		$sort = $this->input('sort');
		$sort = in_array($sort, $sortable, true) ? $sort : 'id';
		$direction = $this->input('direction') === 'asc' ? 'asc' : 'desc';
		$query->orderBy($sort, $direction);

		if ($sort !== 'id') {
			$query->orderByDesc('id');
		}

		$size = $this->request->integer('per_page');
		$rows = $query->paginate(in_array($size, [10, 20, 50, 100], true) ? $size : 20)
			->withQueryString()
			->through($row);

		return Inertia::render('Listing', [
			'resource' => $resource,
			'columns' => $columns,
			'rows' => $rows,
			'filters' => $filters,
			'options' => $options,
			'searchable' => $searchable,
			'values' => $values,
			'scopes' => array_keys($scopes),
			'sortable' => $sortable,
			'sort' => $sort,
			'direction' => $direction,
			'metrics' => $counts,
		]);
	}

	private function input(string $key): string
	{
		$value = $this->request->query($key);

		return is_string($value) ? trim($value) : '';
	}
}

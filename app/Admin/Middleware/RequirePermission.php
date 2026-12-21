<?php

namespace App\Admin\Middleware;

use App\Admin\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequirePermission
{
	public function handle(Request $request, Closure $next, string $permission): Response
	{
		abort_unless(Access::allows($request->user(), $permission), 403);

		return $next($request);
	}
}

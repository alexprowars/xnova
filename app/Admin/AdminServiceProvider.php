<?php

namespace App\Admin;

use Illuminate\Support\ServiceProvider;

final class AdminServiceProvider extends ServiceProvider
{
	public function boot(): void
	{
		$this->loadRoutesFrom(__DIR__ . '/routes.php');
	}
}

<?php

namespace App\Listeners;

use App\Engine\Ai\World\SpyReports;
use App\Events\Engine\Fleet\EspionageReportReceived;

class RememberSpyReport
{
	public function handle(EspionageReportReceived $event): void
	{
		new SpyReports()->receive($event);
	}
}

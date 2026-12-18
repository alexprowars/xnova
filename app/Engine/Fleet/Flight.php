<?php

namespace App\Engine\Fleet;

readonly class Flight
{
	public function __construct(
		public int $distance,
		public int $speed,
		public int $duration,
		public int $fuel,
		public int $capacity,
	)
	{
	}
}

<?php

namespace App\Engine\Enums;

enum ExpeditionOutcome: int
{
	case NothingFound = 0;
	case ResourcesFound = 1;
	case CreditsFound = 2;
	case ShipsFound = 3;
	case Battle = 4;
	case FleetLost = 5;
	case ReturnTimeChanged = 6;
}

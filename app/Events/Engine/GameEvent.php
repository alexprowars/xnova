<?php

namespace App\Events\Engine;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

interface GameEvent extends ShouldDispatchAfterCommit
{
}

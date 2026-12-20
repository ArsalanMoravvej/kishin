<?php

namespace App\Domains\Ship\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class ParentEvent
{
    use Dispatchable, SerializesModels;
}

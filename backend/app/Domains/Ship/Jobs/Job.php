<?php

namespace App\Domains\Ship\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

abstract class Job implements ShouldQueue
{
    use Queueable;
}

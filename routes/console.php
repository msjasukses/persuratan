<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('persuratan:sinkron-guru')->dailyAt('05:00');

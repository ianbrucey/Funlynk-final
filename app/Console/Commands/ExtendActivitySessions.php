<?php

namespace App\Console\Commands;

use App\Services\SessionMaterializer;
use Illuminate\Console\Command;

class ExtendActivitySessions extends Command
{
    protected $signature = 'sessions:extend {--days=90 : Days ahead to materialize sessions}';

    protected $description = 'Materialize activity sessions for hosted activities and complete past sessions (Spec 021).';

    public function handle(SessionMaterializer $materializer): int
    {
        $days = (int) $this->option('days');
        $until = now()->addDays($days);

        $created = $materializer->extendAll($until);
        $completed = $materializer->completePastSessions();

        $this->info("Materialized {$created} new sessions through {$until->toDateString()} and completed {$completed} past sessions.");

        return self::SUCCESS;
    }
}

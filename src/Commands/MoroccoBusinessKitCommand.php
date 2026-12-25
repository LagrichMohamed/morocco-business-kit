<?php

namespace LagrichMohamed\MoroccoBusinessKit\Commands;

use Illuminate\Console\Command;

class MoroccoBusinessKitCommand extends Command
{
    public $signature = 'morocco-business-kit';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}

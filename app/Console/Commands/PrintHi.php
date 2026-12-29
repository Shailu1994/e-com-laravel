<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('learning:hi')]
#[Description('Print hi')]
class PrintHi extends Command
{
    public function handle(): int
    {
        $this->line('hi');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Support\PhoneAddress;
use Illuminate\Console\Command;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Support\Facades\Process;

class Start extends Command
{
    protected $signature = 'start {--port=8000 : The port of the site}';

    protected $description = 'Run the site and the live updates together, in one terminal';

    public function handle(): int
    {
        $port = $this->option('port');

        $servers = [
            'The site' => $this->runInBackground(['serve', '--host=0.0.0.0', "--port={$port}", '--tries=0']),
            'Live updates' => $this->runInBackground(['reverb:start']),
        ];

        sleep(2); // long enough to see a server that cannot start

        if ($this->allAreRunning($servers)) {
            $this->components->info('Running. Leave this window open, and press Ctrl+C to stop.');
            $this->components->twoColumnDetail('QR code for phones', "http://localhost:{$port}/poster");
            $this->components->twoColumnDetail('Employees', "http://localhost:{$port}/login");
            $this->components->twoColumnDetail('Waiting room screen', "http://localhost:{$port}/screen");
            $this->components->twoColumnDetail('From a phone on the same Wi-Fi', 'http://'.PhoneAddress::onTheNetwork().":{$port}");
        }

        while ($this->allAreRunning($servers)) {
            usleep(500_000);
        }

        foreach ($servers as $name => $server) {
            if (! $server->running()) {
                $this->components->error("{$name} stopped:");
                $this->line(trim($server->output().$server->errorOutput()));
            }

            $server->stop();
        }

        return self::FAILURE;
    }

    /**
     * @param  list<string>  $command
     */
    private function runInBackground(array $command): InvokedProcess
    {
        return Process::forever()->path(base_path())->start([PHP_BINARY, 'artisan', ...$command]);
    }

    /**
     * @param  array<string, InvokedProcess>  $servers
     */
    private function allAreRunning(array $servers): bool
    {
        return collect($servers)->every(fn (InvokedProcess $server) => $server->running());
    }
}

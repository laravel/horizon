<?php

namespace Laravel\Horizon\Tests\Feature\Fakes;

use Laravel\Horizon\MasterSupervisor;

class MasterSupervisorWithFakeExit extends MasterSupervisor
{
    public $exited = false;
    public ?int $exitStatus = null;

    /**
     * End the current PHP process.
     *
     * @param  int  $status
     * @return void
     */
    protected function exitProcess($status = 0)
    {
        $this->exited = true;
        $this->exitStatus = $status;
    }
}

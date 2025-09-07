<?php

namespace App\Models;

use HalilCosdu\ChatBot\Models\Thread as BaseThread;
use Database\Factories\ThreadFactory;

class Thread extends BaseThread
{
    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return ThreadFactory::new();
    }
}

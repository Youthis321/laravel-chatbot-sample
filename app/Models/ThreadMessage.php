<?php

namespace App\Models;

use HalilCosdu\ChatBot\Models\ThreadMessage as BaseThreadMessage;
use Database\Factories\ThreadMessageFactory;

class ThreadMessage extends BaseThreadMessage
{
    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return ThreadMessageFactory::new();
    }
}

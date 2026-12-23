<?php

namespace App\Exceptions;

use RuntimeException;

/** Telegram could not be reached, or the bot is not configured. */
class TelegramUnavailable extends RuntimeException
{
}

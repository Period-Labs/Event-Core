<?php
declare(strict_types=1);

namespace Period\EventCore;

/** Every expected failure. Callers branch on the code; the message is for humans and not stable. */
final class EventCoreException extends \RuntimeException
{
    public function __construct(public readonly ErrorCode $errorCode, string $message)
    {
        parent::__construct($message);
    }
}

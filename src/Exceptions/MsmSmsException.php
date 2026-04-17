<?php

namespace Shekili\MsmSms\Exceptions;

use Exception;

class MsmSmsException extends Exception
{
    protected int $errorCode;
    protected string $errorText;

    // MSM error code map
    public static array $errors = [
        0   => 'Missing parameter / XML parse error',
        10  => 'Configuration error',
        20  => 'Invalid msisdn / no valid message to send',
        25  => 'Blacklisted msisdn',
        30  => 'Unauthorized destination network',
        40  => 'Invalid username/password',
        50  => 'Unauthorized sender name',
        60  => 'Insufficient balance',
        80  => 'Invalid validity period',
        85  => 'Invalid delivery datetime',
        90  => 'Exceeded message size limit',
        200 => 'Server error',
    ];

    public function __construct(int $errorCode, ?string $errorText = null)
    {
        $this->errorCode = $errorCode;
        $this->errorText = $errorText ?? (static::$errors[$errorCode] ?? 'Unknown error');

        parent::__construct("[MSM SMS] Error {$errorCode}: {$this->errorText}", $errorCode);
    }

    public function getErrorCode(): int
    {
        return $this->errorCode;
    }

    public function getErrorText(): string
    {
        return $this->errorText;
    }
}

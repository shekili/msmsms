<?php

namespace Shekili\MsmSms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Shekili\MsmSms\MsmSmsResponse send(string $number, string $text)
 * @method static \Shekili\MsmSms\MsmSmsResponse sendBulk(array $messages)
 * @method static \Shekili\MsmSms\MsmSmsResponse sendToMany(array $numbers, string $text)
 * @method static array                         checkStatus(string $messageId)
 * @method static array                         checkTaskStatus(string $taskId)
 * @method static array                         balance()
 * @method static string                        statusLabel(int $code)
 *
 * @see \Shekili\MsmSms\MsmSms
 */
class MsmSms extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'msm-sms';
    }
}

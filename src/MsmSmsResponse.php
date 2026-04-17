<?php

namespace Shekili\MsmSms;

class MsmSmsResponse
{
    public function __construct(
        public readonly int    $errorCode,
        public readonly string $errorText,
        public readonly ?string $messageId   = null,
        public readonly ?int    $charge      = null,
        public readonly ?float  $balance     = null,
    ) {}

    public function isSuccess(): bool
    {
        return $this->errorCode === 100;
    }

    public static function fromHttpString(string $raw): self
    {
        parse_str($raw, $params);

        return new self(
            errorCode:  (int) ($params['errno']      ?? 0),
            errorText:  (string) ($params['errtext']  ?? ''),
            messageId:  isset($params['message_id']) ? (string) $params['message_id'] : null,
            charge:     isset($params['charge'])     ? (int)    $params['charge']     : null,
            balance:    isset($params['balance'])    ? (float)  $params['balance']    : null,
        );
    }

    public static function fromXmlString(string $xml): self
    {
        $parsed = simplexml_load_string($xml);
        $status = $parsed->STATUS ?? $parsed->attributes();

        if ($parsed === false || !isset($parsed->STATUS)) {
            // Try root attributes (error response)
            $attrs = $parsed->attributes();
            return new self(
                errorCode: (int) ($attrs['ErrorCode']  ?? 0),
                errorText: (string) ($attrs['ErrorText'] ?? 'Parse error'),
            );
        }

        $s = $parsed->STATUS->attributes();

        return new self(
            errorCode:  (int)    ($s['res']     ?? 0),
            errorText:  (string) ($s['restxt']  ?? ''),
            messageId:  isset($s['id'])      ? (string) $s['id']      : null,
            charge:     isset($s['charge'])  ? (int)    $s['charge']  : null,
            balance:    isset($s['balance']) ? (float)  $s['balance'] : null,
        );
    }
}

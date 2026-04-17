<?php

namespace Shekili\MsmSms;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Shekili\MsmSms\Exceptions\MsmSmsException;
use Shekili\MsmSms\Models\SmsLog;

class MsmSms
{
    protected Client $client;

    public function __construct(protected array $config)
    {
        $this->client = new Client(['timeout' => 15]);
    }

    // -----------------------------------------------------------------------
    // Send single SMS (HTTP API)
    // -----------------------------------------------------------------------

    /**
     * @param  object|null  $loggable  Polimorfik model (məs. $user, $order)
     * @throws GuzzleException
     */
    public function send(string $number, string $text, ?object $loggable = null): MsmSmsResponse
    {
        try {
            $response = $this->client->get($this->config['http_url'], [
                'query' => [
                    'user'     => $this->config['username'],
                    'password' => $this->config['api_key'],
                    'gsm'      => $number,
                    'from'     => $this->config['sender_name'],
                    'text'     => $text,
                ],
            ]);

            $result = MsmSmsResponse::fromHttpString((string) $response->getBody());

            if (!$result->isSuccess()) {
                throw new MsmSmsException($result->errorCode, $result->errorText);
            }

            $this->writeLog([
                'recipient'  => $number,
                'message'    => $text,
                'driver'     => 'http',
                'message_id' => $result->messageId,
                'charge'     => $result->charge,
                'balance'    => $result->balance,
                'status'     => 0,
            ], $loggable);

            return $result;

        } catch (MsmSmsException $e) {
            $this->writeLog([
                'recipient'  => $number,
                'message'    => $text,
                'driver'     => 'http',
                'error_code' => $e->getErrorCode(),
                'error_text' => $e->getErrorText(),
            ], $loggable);

            throw $e;
        }
    }

    // -----------------------------------------------------------------------
    // Send bulk SMS – each number gets its own text (XML API)
    // -----------------------------------------------------------------------

    /**
     * $messages = [
     *   ['to' => '994501234567', 'text' => 'Hello!'],
     *   ['to' => '994701234567', 'text' => 'Hi!'],
     * ]
     *
     * @throws MsmSmsException|GuzzleException
     */
    public function sendBulk(array $messages, ?object $loggable = null): MsmSmsResponse
    {
        $inserts = '';
        foreach ($messages as $msg) {
            $to   = htmlspecialchars($msg['to'],   ENT_XML1);
            $text = htmlspecialchars($msg['text'], ENT_XML1);
            $inserts .= "\n    <INSERT to=\"{$to}\" text=\"{$text}\" />";
        }

        $xml = $this->buildXmlEnvelope($inserts);

        try {
            $result = $this->postXml($xml);

            foreach ($messages as $msg) {
                $this->writeLog([
                    'recipient'  => $msg['to'],
                    'message'    => $msg['text'],
                    'driver'     => 'xml',
                    'message_id' => $result->messageId,
                    'charge'     => $result->charge,
                    'balance'    => $result->balance,
                    'status'     => 0,
                ], $loggable);
            }

            return $result;

        } catch (MsmSmsException $e) {
            foreach ($messages as $msg) {
                $this->writeLog([
                    'recipient'  => $msg['to'],
                    'message'    => $msg['text'],
                    'driver'     => 'xml',
                    'error_code' => $e->getErrorCode(),
                    'error_text' => $e->getErrorText(),
                ], $loggable);
            }
            throw $e;
        }
    }

    // -----------------------------------------------------------------------
    // Send same text to multiple numbers (XML API)
    // -----------------------------------------------------------------------

    /**
     * @throws MsmSmsException|GuzzleException
     */
    public function sendToMany(array $numbers, string $text, ?object $loggable = null): MsmSmsResponse
    {
        $toNodes = '';
        foreach ($numbers as $number) {
            $n = htmlspecialchars($number, ENT_XML1);
            $toNodes .= "\n        <TO>{$n}</TO>";
        }

        $safeText = htmlspecialchars($text, ENT_XML1);
        $inner    = "\n    <INSERTMSG text=\"{$safeText}\">{$toNodes}\n    </INSERTMSG>";

        $xml = $this->buildXmlEnvelope($inner);

        try {
            $result = $this->postXml($xml);

            foreach ($numbers as $number) {
                $this->writeLog([
                    'recipient'  => $number,
                    'message'    => $text,
                    'driver'     => 'xml',
                    'message_id' => $result->messageId,
                    'charge'     => $result->charge,
                    'balance'    => $result->balance,
                    'status'     => 0,
                ], $loggable);
            }

            return $result;

        } catch (MsmSmsException $e) {
            foreach ($numbers as $number) {
                $this->writeLog([
                    'recipient'  => $number,
                    'message'    => $text,
                    'driver'     => 'xml',
                    'error_code' => $e->getErrorCode(),
                    'error_text' => $e->getErrorText(),
                ], $loggable);
            }
            throw $e;
        }
    }

    // -----------------------------------------------------------------------
    // Status check (single) + logu yenilə
    // -----------------------------------------------------------------------

    /**
     * @throws MsmSmsException|GuzzleException
     */
    public function checkStatus(string $messageId): array
    {
        $response = $this->client->get($this->config['status_url'], [
            'query' => [
                'username'  => $this->config['username'],
                'apikey'    => $this->config['api_key'],
                'messageid' => $messageId,
            ],
        ]);

        $body = (string) $response->getBody();
        parse_str($body, $params);

        if (isset($params['errno']) && (int) $params['errno'] !== 100) {
            throw new MsmSmsException((int) $params['errno'], $params['errtext'] ?? null);
        }

        $status = isset($params['status']) ? (int) $params['status'] : null;

        if ($status !== null) {
            SmsLog::where('message_id', $messageId)->update(['status' => $status]);
        }

        return [
            'msisdn' => $params['msisdn'] ?? null,
            'status' => $status,
            'date'   => $params['date']   ?? null,
        ];
    }

    // -----------------------------------------------------------------------
    // Status check (task / bulk) + logları yenilə
    // -----------------------------------------------------------------------

    /**
     * @throws MsmSmsException|GuzzleException
     */
    public function checkTaskStatus(string $taskId): array
    {
        $response = $this->client->get($this->config['task_url'], [
            'query' => [
                'username' => $this->config['username'],
                'apikey'   => $this->config['api_key'],
                'taskid'   => $taskId,
            ],
        ]);

        $body   = (string) $response->getBody();
        $parsed = simplexml_load_string($body);

        if ($parsed === false) {
            throw new MsmSmsException(0, 'XML parse error');
        }

        $attrs = $parsed->attributes();
        if (isset($attrs['ErrorCode'])) {
            throw new MsmSmsException((int) $attrs['ErrorCode'], (string) $attrs['ErrorText']);
        }

        $messages = [];
        foreach ($parsed->Message as $msg) {
            $a      = $msg->attributes();
            $msisdn = (string) $a['Msisdn'];
            $status = (int)    $a['Status'];

            SmsLog::where('message_id', $taskId)
                  ->where('recipient', $msisdn)
                  ->update(['status' => $status]);

            $messages[] = [
                'msisdn' => $msisdn,
                'status' => $status,
                'date'   => (string) $a['StatusDate'],
            ];
        }

        return $messages;
    }

    // -----------------------------------------------------------------------
    // Balance query
    // -----------------------------------------------------------------------

    /**
     * @throws MsmSmsException|GuzzleException
     */
    public function balance(): array
    {
        $response = $this->client->get($this->config['balance_url'], [
            'query' => [
                'username' => $this->config['username'],
                'apikey'   => $this->config['api_key'],
            ],
        ]);

        $body = (string) $response->getBody();
        parse_str($body, $params);

        if (isset($params['errno'])) {
            throw new MsmSmsException((int) $params['errno'], $params['errtext'] ?? null);
        }

        return [
            'balance' => (float) $params['balance'],
            'date'    => $params['date'],
        ];
    }

    // -----------------------------------------------------------------------
    // Log yazma köməkçisi
    // -----------------------------------------------------------------------

    protected function writeLog(array $data, ?object $loggable = null): SmsLog
    {
        $data['sender_name'] = $this->config['sender_name'] ?? null;

        if ($loggable && method_exists($loggable, 'getMorphClass')) {
            $data['model_type'] = $loggable->getMorphClass();
            $data['model_id']   = $loggable->getKey();
        }

        return SmsLog::create($data);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    protected function buildXmlEnvelope(string $innerXml): string
    {
        $user = htmlspecialchars($this->config['username'],    ENT_XML1);
        $pwd  = htmlspecialchars($this->config['api_key'],     ENT_XML1);
        $from = htmlspecialchars($this->config['sender_name'], ENT_XML1);

        return <<<XML
            <?xml version="1.0" encoding="utf-8"?>
            <SMS-InsRequest>
                <CLIENT user="{$user}" pwd="{$pwd}" from="{$from}"/>{$innerXml}
            </SMS-InsRequest>
            XML;
    }

    /**
     * @throws MsmSmsException|GuzzleException
     */
    protected function postXml(string $xml): MsmSmsResponse
    {
        $response = $this->client->post($this->config['xml_url'], [
            'headers' => ['Content-Type' => 'application/xml; charset=utf-8'],
            'body'    => $xml,
        ]);

        $result = MsmSmsResponse::fromXmlString((string) $response->getBody());

        if (!$result->isSuccess()) {
            throw new MsmSmsException($result->errorCode, $result->errorText);
        }

        return $result;
    }

    // -----------------------------------------------------------------------
    // Status label
    // -----------------------------------------------------------------------

    public static function statusLabel(int $code): string
    {
        return match ($code) {
            0 => 'Pending',
            1 => 'Enroute',
            2 => 'Delivered',
            3 => 'Expired',
            5 => 'Undeliverable',
            8 => 'Rejected',
            9 => 'ExpiredLocal',
            default => 'Unknown',
        };
    }
}

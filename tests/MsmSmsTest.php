<?php

namespace Shekili\MsmSms\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Shekili\MsmSms\Exceptions\MsmSmsException;
use Shekili\MsmSms\MsmSms;
use Shekili\MsmSms\MsmSmsResponse;
use PHPUnit\Framework\TestCase;

class MsmSmsTest extends TestCase
{
    protected array $config = [
        'username'    => 'testuser',
        'api_key'     => 'testapikey',
        'sender_name' => 'TEST',
        'http_url'    => 'http://api.msm.az/sendsms',
        'xml_url'     => 'https://api.msm.az/sendsms',
        'status_url'  => 'https://api.msm.az/query/single',
        'task_url'    => 'https://api.msm.az/query/task',
        'balance_url' => 'https://api.msm.az/query/balance',
        'driver'      => 'http',
    ];

    private function makeClient(array $responses): MsmSms
    {
        $mock    = new MockHandler($responses);
        $handler = HandlerStack::create($mock);
        $guzzle  = new Client(['handler' => $handler]);

        $sms = new MsmSms($this->config);

        // Inject mock client via reflection
        $ref = new \ReflectionProperty(MsmSms::class, 'client');
        $ref->setAccessible(true);
        $ref->setValue($sms, $guzzle);

        return $sms;
    }

    public function test_send_success(): void
    {
        $sms    = $this->makeClient([new Response(200, [], 'errno=100&errtext=OK&message_id=526973&charge=1&balance=123')]);
        $result = $sms->send('994501234567', 'Test message');

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('526973', $result->messageId);
        $this->assertEquals(123.0, $result->balance);
    }

    public function test_send_throws_on_error(): void
    {
        $this->expectException(MsmSmsException::class);
        $this->expectExceptionCode(60);

        $sms = $this->makeClient([new Response(200, [], 'errno=60&errtext=Insufficient+balance')]);
        $sms->send('994501234567', 'Test');
    }

    public function test_send_to_many_success(): void
    {
        $xmlResponse = <<<XML
<?xml version="1.0" encoding="utf-8" ?>
<SMS-Response>
    <STATUS res="100" restxt="OK" id="1141205172211" valid="2" charge="2" balance="43507" />
</SMS-Response>
XML;
        $sms    = $this->makeClient([new Response(200, [], $xmlResponse)]);
        $result = $sms->sendToMany(['994501234567', '994701234567'], 'Hello!');

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('1141205172211', $result->messageId);
    }

    public function test_balance_query(): void
    {
        $sms    = $this->makeClient([new Response(200, [], 'balance=150&date=2025-01-01T10:00:00')]);
        $result = $sms->balance();

        $this->assertEquals(150.0, $result['balance']);
    }

    public function test_check_status(): void
    {
        $sms    = $this->makeClient([new Response(200, [], 'msisdn=994501234567&status=2&date=22-11-08T11:53:31')]);
        $result = $sms->checkStatus('526973');

        $this->assertEquals(2, $result['status']);
        $this->assertEquals('994501234567', $result['msisdn']);
    }

    public function test_status_label(): void
    {
        $this->assertEquals('Delivered', MsmSms::statusLabel(2));
        $this->assertEquals('Pending', MsmSms::statusLabel(0));
        $this->assertEquals('Rejected', MsmSms::statusLabel(8));
    }

    public function test_response_from_http_string(): void
    {
        $r = MsmSmsResponse::fromHttpString('errno=100&errtext=OK&message_id=999&charge=1&balance=50');
        $this->assertTrue($r->isSuccess());
        $this->assertEquals('999', $r->messageId);
    }
}

<?php

use KMsalehi\IrSms\Exceptions\SmsException;
use KMsalehi\IrSms\Gateways\FarazSms;
use PHPUnit\Framework\TestCase;

class FarazSmsGatewayDouble extends FarazSms
{
    public array $calls = [];
    public $nextResponse = '';

    protected function request(string $method, string $url, ?array $payload = null)
    {
        $this->calls[] = [
            'method' => $method,
            'url' => $url,
            'payload' => $payload,
            'headers' => $this->headers(),
        ];

        return $this->nextResponse;
    }
}

class FarazSmsTest extends TestCase
{
    private function successResponse(array $data = []): string
    {
        return json_encode([
            'status' => 'success',
            'message' => '',
            'data' => $data,
        ]);
    }

    public function testSendSimpleSmsSuccess()
    {
        $gateway = new FarazSmsGatewayDouble(null, '50002178584000');
        $gateway->nextResponse = $this->successResponse([
            'id' => 6976329,
            'type' => 'simple',
            'status' => 'in-queue',
        ]);

        $result = $gateway->send('09120000000', 'Hello from Faraz SMS');

        $this->assertTrue($result);
        $this->assertCount(1, $gateway->calls);
        $this->assertSame('POST', $gateway->calls[0]['method']);
        $this->assertSame('https://api.farazsms.com/ws/v1/sms/simple', $gateway->calls[0]['url']);
        $this->assertSame([
            'text' => 'Hello from Faraz SMS',
            'recipients' => ['09120000000'],
            'line_number' => '50002178584000',
            'number_format' => 'english',
        ], $gateway->calls[0]['payload']);
        $this->assertSame([
            'Api-Key: secret-key',
            'Content-Type: application/json',
            'Accept: application/json',
        ], $gateway->calls[0]['headers']);
    }

    public function testSendSimpleSmsFailure()
    {
        $gateway = new FarazSmsGatewayDouble(null, '50002178584000');
        $gateway->nextResponse = json_encode([
            'status' => 'error',
            'message' => 'Unauthorized',
            'data' => null,
        ]);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessage('Unauthorized');

        $gateway->send('09120000000', 'Hello from Faraz SMS');
    }

    public function testSendByPatternSuccess()
    {
        $gateway = new FarazSmsGatewayDouble();
        $gateway->nextResponse = $this->successResponse([
            'id' => 6976329,
            'type' => 'pattern',
            'status' => 'in-queue',
        ]);

        $result = $gateway->sendByPattern('YOUR_PATTERN_CODE', [
            ['code' => '12345'],
            ['name' => 'Ali'],
        ], '09120000000', '50002178584000');

        $this->assertTrue($result);
        $this->assertCount(1, $gateway->calls);
        $this->assertSame('POST', $gateway->calls[0]['method']);
        $this->assertSame('https://api.farazsms.com/ws/v1/sms/pattern', $gateway->calls[0]['url']);
        $this->assertSame([
            'code' => 'YOUR_PATTERN_CODE',
            'attributes' => [
                'code' => '12345',
                'name' => 'Ali',
            ],
            'recipient' => '09120000000',
            'line_number' => '50002178584000',
            'number_format' => 'english',
        ], $gateway->calls[0]['payload']);
    }

    public function testSendByPatternUsesConfiguredLineNumber()
    {
        $gateway = new FarazSmsGatewayDouble();
        $gateway->nextResponse = $this->successResponse();

        $result = $gateway->sendByPattern('YOUR_PATTERN_CODE', [
            ['code' => '12345'],
        ], '09120000000');

        $this->assertTrue($result);
        $this->assertSame('50002178584000', $gateway->calls[0]['payload']['line_number']);
    }

    public function testSendByPatternFailure()
    {
        $gateway = new FarazSmsGatewayDouble(null, '50002178584000');
        $gateway->nextResponse = json_encode([
            'status' => 'error',
            'message' => 'Invalid pattern code',
            'data' => null,
        ]);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessage('Invalid pattern code');

        $gateway->sendByPattern('BAD_CODE', [
            ['code' => '12345'],
        ], '09120000000');
    }

    public function testGetBalanceSuccess()
    {
        $gateway = new FarazSmsGatewayDouble();
        $gateway->nextResponse = $this->successResponse([
            'balanceAmount' => 5000,
            'balanceCount' => 25,
            'details' => [
                [
                    'count' => 25,
                    'rate' => 200,
                    'amount' => 5000,
                ],
            ],
        ]);

        $balance = $gateway->getBalance();

        $this->assertSame('GET', $gateway->calls[0]['method']);
        $this->assertSame('https://api.farazsms.com/ws/v1/account/balance', $gateway->calls[0]['url']);
        $this->assertNull($gateway->calls[0]['payload']);
        $this->assertSame(5000, $balance['balanceAmount']);
        $this->assertSame(25, $balance['balanceCount']);
    }

    public function testGetBalanceFailure()
    {
        $gateway = new FarazSmsGatewayDouble();
        $gateway->nextResponse = json_encode([
            'status' => 'error',
            'message' => 'Unauthorized',
            'data' => null,
        ]);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessage('Unauthorized');

        $gateway->getBalance();
    }

    public function testSendRequiresLineNumber()
    {
        $gateway = new FarazSmsGatewayDouble();

        $reflection = new ReflectionProperty(FarazSms::class, 'from');
        $reflection->setAccessible(true);
        $reflection->setValue($gateway, null);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessage('The sender number is not set.');

        $gateway->send('09120000000', 'Hello from Faraz SMS');
    }
}

<?php

namespace KMsalehi\IrSms\Gateways;

use KMsalehi\IrSms\Config\Config;
use KMsalehi\IrSms\Contracts\PatternSend;
use KMsalehi\IrSms\Contracts\SimpleSend;
use KMsalehi\IrSms\Exceptions\SmsException;

// farazsms.com gateway
class FarazSms implements PatternSend, SimpleSend
{
    protected $apiKey;
    protected $apiUrl = 'https://api.farazsms.com/ws/v1/sms/simple';
    protected const apiPatternUrl = 'https://api.farazsms.com/ws/v1/sms/pattern';
    protected const apiBalanceUrl = 'https://api.farazsms.com/ws/v1/account/balance';
    protected $from;
    protected $to;
    protected $debug;


    public function __construct(?string $to = null, ?string $from = null)
    {
        $this->from = $from;
        $this->to = $to;
        $config = new Config();
        $this->apiKey = $config->getKey('farazsms');
        $this->debug = $config->get('debug');

        if (empty($this->from)) {
            $gatewayConfig = $config->get('farazsms');
            $this->from = is_array($gatewayConfig) ? ($gatewayConfig['line_number'] ?? null) : null;
        }
    }

    public function send(string $to, string $message): bool
    {
        $lineNumber = $this->resolveLineNumber($this->from);

        $messageData = [
            'text' => $message,
            'recipients' => [$to],
            'line_number' => $lineNumber,
            'number_format' => 'english',
        ];

        $response = $this->request('POST', $this->apiUrl, $messageData);

        return $this->handleSendResponse($response);
    }

    public function sendByPattern(string $patternId,  array $inputs, string $to, ?string $from = null)
    {
        $lineNumber = $this->resolveLineNumber($from);

        $messageData = [
            'code' => $patternId,
            'attributes' => $this->normalizeAttributes($inputs),
            'recipient' => $to,
            'line_number' => $lineNumber,
            'number_format' => 'english',
        ];

        $response = $this->request('POST', self::apiPatternUrl, $messageData);

        return $this->handleSendResponse($response);
    }

    public function getBalance()
    {
        $response = $this->request('GET', self::apiBalanceUrl);
        $decodedResponse = json_decode($response, true);

        if (($decodedResponse['status'] ?? null) === 'success') {
            return $decodedResponse['data'] ?? [];
        }

        if ($this->debug) {
            throw new SmsException(
                $decodedResponse['message'] ?? 'Unable to fetch Faraz SMS account balance.',
                0,
                $response
            );
        }

        return false;
    }

    protected function resolveLineNumber(?string $from): string
    {
        $lineNumber = !empty($from) ? $from : $this->from;

        if (empty($lineNumber)) {
            throw new SmsException('The sender number is not set. Please set the sender number in the constructor or pass it as an argument.');
        }

        return $lineNumber;
    }

    protected function normalizeAttributes(array $inputs): array
    {
        if ($inputs === []) {
            return [];
        }

        if (!array_is_list($inputs)) {
            return $inputs;
        }

        $attributes = [];
        foreach ($inputs as $row) {
            if (!is_array($row) || $row === []) {
                continue;
            }

            $key = array_keys($row)[0];
            $attributes[$key] = array_values($row)[0];
        }

        return $attributes;
    }

    protected function handleSendResponse($response): bool
    {
        $decodedResponse = json_decode($response, true);

        if (($decodedResponse['status'] ?? null) === 'success') {
            return true;
        }

        if ($this->debug) {
            throw new SmsException(
                $decodedResponse['message'] ?? 'Faraz SMS request failed.',
                0,
                $response
            );
        }

        return false;
    }

    protected function request(string $method, string $url, ?array $payload = null)
    {
        $curl = curl_init();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $this->headers(),
        ];

        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
    }

    protected function headers(): array
    {
        return [
            'Api-Key: ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ];
    }
}

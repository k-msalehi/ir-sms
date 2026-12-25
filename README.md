# IrSms Package

This package provides an interface to interact with Iranian SMS gateways for sending SMS messages using patterns.

## Installation

To install the package, use Composer:

```sh
composer require kmsalehi/ir-sms
```

## Configuration

There is a configuration file in config/ir-sms.php with the following structure:

```php
<?php
return [
    'debug' => true,
    'sms.ir' => [
        'api_key' => 'your_api_key_here',
        'username' => 'your_username_here',
        'password' => 'your_password_here',
    ],
    'kavenegar' => [
        'api_key' => 'your_api_key_here',
    ],
    'farazsms' => [
        'api_key' => 'your_api_key_here',
        'line_number' => 'your_line_number_here',
    ],
];
```

You can also create a config/ir-sms-local.php file to override the default configuration.

Official Faraz SMS API documentation is available at [https://docs.farazsms.com](https://docs.farazsms.com). The gateway uses `https://api.farazsms.com` and authenticates with the `Api-Key` header. The Faraz SMS website is [https://farazsms.com](https://farazsms.com).

## Usage

### Sending SMS by Pattern
To send an SMS using a pattern, use the SmsIr class.

### Faraz SMS
Use the `KMsalehi\IrSms\Gateways\FarazSms` class to send a simple SMS, send a pattern/OTP SMS, or read the account balance.

```php
<?php

use KMsalehi\IrSms\Gateways\FarazSms;

$sms = new FarazSms(null, 'your_line_number_here');

$sms->send('09120000000', 'Hello from Faraz SMS');

$sms->sendByPattern('YOUR_PATTERN_CODE', [
    ['code' => '12345'],
], '09120000000');

$balance = $sms->getBalance();
```

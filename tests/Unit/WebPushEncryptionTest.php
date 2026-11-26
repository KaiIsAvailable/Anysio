<?php

namespace Tests\Unit;

use Minishlink\WebPush\{Encryption, VAPID};
use PHPUnit\Framework\TestCase;

class WebPushEncryptionTest extends TestCase
{
    public function test_the_runtime_can_encrypt_payloads_and_sign_vapid_headers(): void
    {
        $keys = VAPID::createVapidKeys();
        $auth = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        $encrypted = Encryption::encrypt('Test notification', $keys['publicKey'], $auth, 'aes128gcm');
        $this->assertNotEmpty($encrypted['cipherText']);
        $this->assertSame(65, strlen($encrypted['localPublicKey']));
        $this->assertSame(16, strlen($encrypted['salt']));

        $decode = fn ($key) => base64_decode(strtr($key, '-_', '+/'));
        $headers = VAPID::getVapidHeaders('https://fcm.googleapis.com', 'mailto:hello@example.com',
            $decode($keys['publicKey']), $decode($keys['privateKey']), 'aes128gcm');
        $this->assertStringStartsWith('vapid t=', $headers['Authorization']);
    }
}

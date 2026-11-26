<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateWebPushKeys extends Command
{
    protected $signature = 'webpush:keys';

    protected $description = 'Generate VAPID keys in .env without displaying the private key';

    public function handle(): int
    {
        $path = app()->environmentFilePath();
        $contents = file_get_contents($path);
        if (preg_match('/^WEBPUSH_(?:PUBLIC|PRIVATE)_KEY=.+$/m', $contents)) {
            $this->error('Web Push keys already exist. Keep them stable so current subscriptions continue working.');
            return self::FAILURE;
        }

        try {
            $keys = VAPID::createVapidKeys();
        } catch (\Throwable $exception) {
            $this->error('Unable to generate keys. On Windows, set OPENSSL_CONF to your openssl.cnf path before starting PHP.');
            return self::FAILURE;
        }
        foreach (['WEBPUSH_PUBLIC_KEY' => $keys['publicKey'], 'WEBPUSH_PRIVATE_KEY' => $keys['privateKey']] as $name => $value) {
            $line = $name.'='.$value;
            $contents = preg_match('/^'.$name.'=.*$/m', $contents)
                ? preg_replace('/^'.$name.'=.*$/m', $line, $contents)
                : rtrim($contents).PHP_EOL.$line.PHP_EOL;
        }
        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            $this->error('Unable to save Web Push keys.');
            return self::FAILURE;
        }
        $this->info('Web Push keys saved in .env. Clear cached configuration and restart push workers if needed.');
        return self::SUCCESS;
    }
}

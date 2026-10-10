<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Pre-flight check for Google sign-in setup. Prints whether each piece is
 * configured and the exact redirect URI to register in Google Cloud Console.
 * Never prints secret values.
 */
class GoogleCheck extends Command
{
    protected $signature = 'google:check';

    protected $description = 'Verify Google sign-in configuration without revealing secrets';

    public function handle(): int
    {
        $services = config('services.google', []);
        $clientId = (string) ($services['client_id'] ?? '');
        $clientSecret = (string) ($services['client_secret'] ?? '');
        $redirect = (string) ($services['redirect'] ?? '');
        $appUrl = rtrim((string) config('app.url'), '/');

        $this->line('GOOGLE_CLIENT_ID: '.($clientId !== '' ? 'set' : '<fg=red>missing</>'));
        $this->line('GOOGLE_CLIENT_SECRET: '.($clientSecret !== '' ? 'set' : '<fg=red>missing</>'));
        $this->line('Redirect URI (register this EXACTLY under Authorized redirect URIs):');
        $this->line('  '.($redirect !== '' ? $redirect : '<fg=red>missing</>'));
        $this->line('APP_URL: '.$appUrl);

        if ($redirect !== '') {
            $redirectHost = (string) parse_url($redirect, PHP_URL_HOST);
            $appHost = (string) parse_url($appUrl, PHP_URL_HOST);
            if ($redirectHost !== '' && $appHost !== '' && $redirectHost !== $appHost) {
                $this->warn("Warning: APP_URL host ({$appHost}) differs from redirect URI host ({$redirectHost}).");
                $this->warn('Your browser, APP_URL, and the Google console entry must all use the same host and port.');
            }
        }

        $domains = config('auth-google.allowed_domains', []);
        $this->line('Allowed domains: '.($domains === [] ? '<fg=red>none (all sign-ins rejected)</>' : implode(', ', $domains)));

        if (app()->configurationIsCached()) {
            $this->warn('Warning: configuration is cached. Run `php artisan config:clear` after changing .env.');
        }

        if ($clientId === '' || $clientSecret === '' || $redirect === '') {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

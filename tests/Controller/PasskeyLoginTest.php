<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PasskeyLoginTest extends WebTestCase
{
    #[Test]
    public function passwordLoginRemainsAvailableAlongsidePasskeyLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"]');
        self::assertSelectorExists('input[name="_password"]');
        self::assertSelectorExists('button[data-passkey-action="login"][data-options-url="/login/passkey/options"]');
    }

    #[Test]
    public function passkeyManagementRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/passkeys');

        self::assertResponseRedirects('/login');
    }

    #[Test]
    public function passkeyRegistrationOptionsRequireAuthentication(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/admin/passkeys/add/options',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{}',
        );

        self::assertResponseRedirects('/login');
    }
}
<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    #[Test]
    public function eachUserGetsAnOpaqueWebauthnHandle(): void
    {
        $firstUser = new User();
        $secondUser = new User();

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $firstUser->getWebauthnUserHandle());
        self::assertNotSame($firstUser->getWebauthnUserHandle(), $secondUser->getWebauthnUserHandle());
    }
}
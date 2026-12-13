<?php

namespace App\Tests\Security;

use App\Security\PasskeyCounterChecker;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webauthn\CredentialRecord;
use Webauthn\Exception\CounterException;

final class PasskeyCounterCheckerTest extends TestCase
{
    #[Test]
    public function acceptsZeroCountersUsedBySyncedPasskeys(): void
    {
        $credentialRecord = $this->createStub(CredentialRecord::class);
        $credentialRecord->counter = 0;

        (new PasskeyCounterChecker())->check($credentialRecord, 0);

        self::assertSame(0, $credentialRecord->counter);
    }

    #[Test]
    public function rejectsARepeatedPositiveCounter(): void
    {
        $credentialRecord = $this->createStub(CredentialRecord::class);
        $credentialRecord->counter = 3;

        $this->expectException(CounterException::class);

        (new PasskeyCounterChecker())->check($credentialRecord, 3);
    }

    #[Test]
    public function acceptsAnIncreasingCounter(): void
    {
        $credentialRecord = $this->createStub(CredentialRecord::class);
        $credentialRecord->counter = 3;

        (new PasskeyCounterChecker())->check($credentialRecord, 4);

        self::assertSame(3, $credentialRecord->counter);
    }
}
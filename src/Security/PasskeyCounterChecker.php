<?php

namespace App\Security;

use Webauthn\Counter\CounterChecker;
use Webauthn\CredentialRecord;
use Webauthn\Exception\CounterException;

final class PasskeyCounterChecker implements CounterChecker
{
    public function check(CredentialRecord $credentialRecord, int $currentCounter): void
    {
        if ($credentialRecord->counter === 0 && $currentCounter === 0) {
            return;
        }

        $currentCounter > $credentialRecord->counter || throw CounterException::create(
            $currentCounter,
            $credentialRecord->counter,
            'Invalid counter.',
        );
    }
}
<?php

namespace App\Repository;

use App\Entity\PasskeyCredential;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * @extends ServiceEntityRepository<PasskeyCredential>
 */
class PasskeyCredentialRepository extends ServiceEntityRepository implements CredentialRecordRepositoryInterface, CanSaveCredentialRecord
{
    private readonly SerializerInterface $credentialSerializer;

    public function __construct(
        ManagerRegistry $registry,
        private readonly UserRepository $userRepository,
        WebauthnSerializerFactory $serializerFactory,
    ) {
        parent::__construct($registry, PasskeyCredential::class);
        $this->credentialSerializer = $serializerFactory->create();
    }

    /**
     * @return list<CredentialRecord>
     */
    public function findAllForUserEntity(PublicKeyCredentialUserEntity $publicKeyCredentialUserEntity): array
    {
        $user = $this->userRepository->findUserByWebauthnUserHandle($publicKeyCredentialUserEntity->id);
        if ($user === null) {
            return [];
        }

        return array_map(
            fn (PasskeyCredential $credential): CredentialRecord => $this->deserializeCredential($credential),
            $this->findForUser($user),
        );
    }

    public function findOneByCredentialId(string $publicKeyCredentialId): ?CredentialRecord
    {
        $credential = $this->findOneBy(['credentialIdHash' => hash('sha256', $publicKeyCredentialId)]);

        return $credential instanceof PasskeyCredential ? $this->deserializeCredential($credential) : null;
    }

    public function saveCredentialRecord(CredentialRecord $credentialRecord): void
    {
        $user = $this->userRepository->findUserByWebauthnUserHandle($credentialRecord->userHandle);
        if ($user === null) {
            throw new InvalidArgumentException('The passkey does not belong to an existing user.');
        }

        $credentialIdHash = hash('sha256', $credentialRecord->publicKeyCredentialId);
        $credential = $this->findOneBy(['credentialIdHash' => $credentialIdHash]);

        if (!$credential instanceof PasskeyCredential) {
            $credential = (new PasskeyCredential())
                ->setUser($user)
                ->setCredentialIdHash($credentialIdHash);
        } elseif ($credential->getUser()?->getId() !== $user->getId()) {
            throw new InvalidArgumentException('The passkey cannot be assigned to a different user.');
        }

        $credential->setCredentialData($this->credentialSerializer->serialize($credentialRecord, 'json'));
        $this->getEntityManager()->persist($credential);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<PasskeyCredential>
     */
    public function findForUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['createdAt' => 'DESC']);
    }

    private function deserializeCredential(PasskeyCredential $credential): CredentialRecord
    {
        $record = $this->credentialSerializer->deserialize($credential->getCredentialData(), CredentialRecord::class, 'json');
        if (!$record instanceof CredentialRecord) {
            throw new InvalidArgumentException('The stored passkey data is invalid.');
        }

        return $record;
    }
}
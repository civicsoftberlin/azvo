<?php

namespace App\Entity;

use App\Repository\PasskeyCredentialRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PasskeyCredentialRepository::class)]
#[ORM\Table(name: 'passkey_credential')]
#[ORM\UniqueConstraint(name: 'UNIQ_PASSKEY_CREDENTIAL_HASH', fields: ['credentialIdHash'])]
class PasskeyCredential
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 64)]
    private string $credentialIdHash = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $credentialData = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getCredentialIdHash(): string
    {
        return $this->credentialIdHash;
    }

    public function setCredentialIdHash(string $credentialIdHash): static
    {
        $this->credentialIdHash = $credentialIdHash;

        return $this;
    }

    public function getCredentialData(): string
    {
        return $this->credentialData;
    }

    public function setCredentialData(string $credentialData): static
    {
        $this->credentialData = $credentialData;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
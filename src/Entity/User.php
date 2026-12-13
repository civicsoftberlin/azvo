<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_USERNAME', fields: ['username'])]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_WEBAUTHN_HANDLE', fields: ['webauthnUserHandle'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $username = null;

    #[ORM\Column(length: 32)]
    private string $webauthnUserHandle;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    /**
     * @var Collection<int, OvertimeEntry>
     */
    #[ORM\OneToMany(targetEntity: OvertimeEntry::class, mappedBy: 'createdBy')]
    private Collection $overtimeEntries;

    public function __construct()
    {
        $this->webauthnUserHandle = bin2hex(random_bytes(16));
        $this->overtimeEntries = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->username;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWebauthnUserHandle(): string
    {
        return $this->webauthnUserHandle;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    /**
     * @return Collection<int, OvertimeEntry>
     */
    public function getOvertimeEntries(): Collection
    {
        return $this->overtimeEntries;
    }

    public function addOvertimeEntry(OvertimeEntry $overtimeEntry): static
    {
        if (!$this->overtimeEntries->contains($overtimeEntry)) {
            $this->overtimeEntries->add($overtimeEntry);
            $overtimeEntry->setCreatedBy($this);
        }

        return $this;
    }

    public function removeOvertimeEntry(OvertimeEntry $overtimeEntry): static
    {
        if ($this->overtimeEntries->removeElement($overtimeEntry)) {
            // set the owning side to null (unless already changed)
            if ($overtimeEntry->getCreatedBy() === $this) {
                $overtimeEntry->setCreatedBy(null);
            }
        }

        return $this;
    }
}

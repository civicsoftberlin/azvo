<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213210500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds opaque WebAuthn user handles and persistent passkey storage.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` ADD webauthn_user_handle VARCHAR(32) DEFAULT NULL');
        foreach ($this->connection->fetchFirstColumn('SELECT id FROM `user`') as $userId) {
            $this->addSql('UPDATE `user` SET webauthn_user_handle = ? WHERE id = ?', [bin2hex(random_bytes(16)), $userId]);
        }
        $this->addSql('ALTER TABLE `user` CHANGE webauthn_user_handle webauthn_user_handle VARCHAR(32) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_WEBAUTHN_HANDLE ON `user` (webauthn_user_handle)');
        $this->addSql('CREATE TABLE passkey_credential (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, credential_id_hash VARCHAR(64) NOT NULL, credential_data LONGTEXT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_PASSKEY_CREDENTIAL_HASH (credential_id_hash), INDEX IDX_PASSKEY_CREDENTIAL_USER (user_id), PRIMARY KEY(id), CONSTRAINT FK_PASSKEY_CREDENTIAL_USER FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE passkey_credential');
        $this->addSql('DROP INDEX UNIQ_USER_WEBAUTHN_HANDLE ON `user`');
        $this->addSql('ALTER TABLE `user` DROP webauthn_user_handle');
    }
}
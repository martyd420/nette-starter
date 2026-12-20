<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220000000 extends AbstractMigration
{
	public function getDescription(): string
	{
		return 'Initial schema';
	}

	public function up(Schema $schema): void
	{
		$this->addSql('CREATE TABLE address (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, street VARCHAR(255) NOT NULL, city VARCHAR(255) NOT NULL, zip VARCHAR(255) NOT NULL, country VARCHAR(255) NOT NULL, user_id INT NOT NULL, INDEX IDX_D4E6F81A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8MB4');
		$this->addSql('CREATE TABLE log (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, level VARCHAR(255) NOT NULL, message LONGTEXT NOT NULL, context LONGTEXT DEFAULT NULL, source VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8MB4');
		$this->addSql('CREATE TABLE login_attempt (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(255) NOT NULL, ip_address VARCHAR(45) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_8C11C1B22FFD58C8B8E8428 (ip_address, created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8MB4');
		$this->addSql('CREATE TABLE password_reset_token (id INT AUTO_INCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_6B7BA4B6B3BC57DA (token_hash), INDEX IDX_6B7BA4B6A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8MB4');
		$this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(255) NOT NULL, password_hash VARCHAR(255) NOT NULL, roles JSON NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8MB4');
		$this->addSql('CREATE TABLE user_profile (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(255) DEFAULT NULL, last_name VARCHAR(255) DEFAULT NULL, phone VARCHAR(255) DEFAULT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_D95AB405A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8MB4');
		$this->addSql('ALTER TABLE address ADD CONSTRAINT FK_D4E6F81A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
		$this->addSql('ALTER TABLE password_reset_token ADD CONSTRAINT FK_6B7BA4B6A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
		$this->addSql('ALTER TABLE user_profile ADD CONSTRAINT FK_D95AB405A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
	}

	public function down(Schema $schema): void
	{
		$this->addSql('ALTER TABLE address DROP FOREIGN KEY FK_D4E6F81A76ED395');
		$this->addSql('ALTER TABLE password_reset_token DROP FOREIGN KEY FK_6B7BA4B6A76ED395');
		$this->addSql('ALTER TABLE user_profile DROP FOREIGN KEY FK_D95AB405A76ED395');
		$this->addSql('DROP TABLE address');
		$this->addSql('DROP TABLE log');
		$this->addSql('DROP TABLE login_attempt');
		$this->addSql('DROP TABLE password_reset_token');
		$this->addSql('DROP TABLE `user`');
		$this->addSql('DROP TABLE user_profile');
	}
}

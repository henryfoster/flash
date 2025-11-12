<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240714104121 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE fsrs45_state ADD states JSONB NOT NULL');
        $this->addSql('ALTER TABLE fsrs45_state ADD seed VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE fsrs45_state ADD scheduled_days INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE fsrs45_state DROP states');
        $this->addSql('ALTER TABLE fsrs45_state DROP seed');
        $this->addSql('ALTER TABLE fsrs45_state DROP scheduled_days');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Згенеровано make:migration з сутностей. Виконується один раз:
 * таблиця doctrine_migration_versions пам'ятає, що вже застосовано.
 */
final class Version20261126180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Бібліотека: таблиці author і book (ManyToOne book.author_id → author.id)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE author (
              id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
              name VARCHAR(100) NOT NULL,
              slug VARCHAR(120) NOT NULL,
              birth_year INTEGER DEFAULT NULL,
              death_year INTEGER DEFAULT NULL,
              bio CLOB DEFAULT NULL
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BDAFD8C8989D9B62 ON author (slug)');
        $this->addSql(<<<'SQL'
            CREATE TABLE book (
              id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
              title VARCHAR(150) NOT NULL,
              slug VARCHAR(160) NOT NULL,
              year INTEGER NOT NULL,
              genre VARCHAR(50) NOT NULL,
              pages INTEGER DEFAULT NULL,
              description CLOB DEFAULT NULL,
              author_id INTEGER NOT NULL,
              CONSTRAINT FK_CBE5A331F675F31B FOREIGN KEY (author_id) REFERENCES author (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CBE5A331989D9B62 ON book (slug)');
        $this->addSql('CREATE INDEX IDX_CBE5A331F675F31B ON book (author_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE book');
        $this->addSql('DROP TABLE author');
    }
}

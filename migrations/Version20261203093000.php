<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Exception\IrreversibleMigration;

final class Version20261203093000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store course durations as non-negative integer hours.';
    }

    public function isTransactional(): bool
    {
        return !($this->connection->getDatabasePlatform() instanceof SQLitePlatform);
    }

    public function up(Schema $schema): void
    {
        foreach ($this->connection->fetchFirstColumn('SELECT duration FROM course') as $duration) {
            if (!is_string($duration) || preg_match('/^-?\d+(?:\s*(?:heures?|h))?$/iu', trim($duration)) !== 1) {
                $this->abortIf(
                    true,
                    'Every course duration must be a number of hours (for example, "8" or "8 heures") before this migration can run.',
                );
            }
        }

        $databasePlatform = $this->connection->getDatabasePlatform();

        if ($databasePlatform instanceof SQLitePlatform) {
            $this->addSql('PRAGMA foreign_keys = OFF');
            $this->addSql('CREATE TABLE course_new (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(200) NOT NULL, summary VARCHAR(500) NOT NULL, description CLOB NOT NULL, price DOUBLE PRECISION NOT NULL, duration INTEGER NOT NULL, image VARCHAR(500) DEFAULT NULL, program VARCHAR(500) DEFAULT NULL, published BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INTEGER NOT NULL, level_id INTEGER NOT NULL, CONSTRAINT CHK_course_duration_nonnegative CHECK (duration >= 0), CONSTRAINT FK_169E6FB912469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_169E6FB95FB14BA7 FOREIGN KEY (level_id) REFERENCES level (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
            $this->addSql('INSERT INTO course_new (id, title, slug, summary, description, price, duration, image, program, published, created_at, updated_at, category_id, level_id) SELECT id, title, slug, summary, description, CAST(price AS REAL), ABS(CAST(TRIM(duration) AS INTEGER)), image, program, published, created_at, updated_at, category_id, level_id FROM course');
            $this->addSql('DROP TABLE course');
            $this->addSql('ALTER TABLE course_new RENAME TO course');
            $this->addSql('CREATE UNIQUE INDEX uniq_course_slug ON course (slug)');
            $this->addSql('CREATE INDEX IDX_169E6FB912469DE2 ON course (category_id)');
            $this->addSql('CREATE INDEX IDX_169E6FB95FB14BA7 ON course (level_id)');
            $this->addSql('PRAGMA foreign_keys = ON');
            return;
        }

        if ($databasePlatform instanceof AbstractMySQLPlatform) {
            $this->addSql('UPDATE course SET duration = ABS(CAST(TRIM(duration) AS SIGNED))');
            $this->addSql('ALTER TABLE course MODIFY duration INT NOT NULL, ADD CONSTRAINT CHK_course_duration_nonnegative CHECK (duration >= 0)');
            return;
        }

        if ($databasePlatform instanceof PostgreSQLPlatform) {
            $this->addSql("UPDATE course SET duration = ABS(substring(TRIM(duration) from '^-?[0-9]+')::integer)");
            $this->addSql('ALTER TABLE course ALTER duration TYPE INTEGER USING duration::integer, ADD CONSTRAINT CHK_course_duration_nonnegative CHECK (duration >= 0)');
            return;
        }

        $this->abortIf(true, sprintf('Unsupported database platform: %s', $databasePlatform::class));
    }

    public function down(Schema $schema): void
    {
        throw new IrreversibleMigration('Course durations are now stored as hours; the original textual values cannot be restored.');
    }
}

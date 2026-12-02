<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Exception\IrreversibleMigration;

final class Version20261117090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align catalog fields and add user activity timestamps without discarding existing records.';
    }

    public function isTransactional(): bool
    {
        return !($this->connection->getDatabasePlatform() instanceof SQLitePlatform);
    }

    public function up(Schema $schema): void
    {
        $databasePlatform = $this->connection->getDatabasePlatform();

        if ($databasePlatform instanceof SQLitePlatform) {
            $this->addSql('PRAGMA foreign_keys = OFF');
            $this->rebuildSqliteTables();
            $this->addSql('PRAGMA foreign_keys = ON');
            return;
        }

        if ($databasePlatform instanceof AbstractMySQLPlatform) {
            $this->addSql('ALTER TABLE category MODIFY name VARCHAR(150) NOT NULL, MODIFY slug VARCHAR(160) NOT NULL');
            $this->addSql('ALTER TABLE level CHANGE prerequisite description LONGTEXT NOT NULL, MODIFY name VARCHAR(100) NOT NULL');
            $this->addSql('ALTER TABLE course MODIFY title VARCHAR(255) NOT NULL, MODIFY summary VARCHAR(500) NOT NULL, MODIFY price DOUBLE PRECISION NOT NULL, MODIFY duration VARCHAR(100) NOT NULL');
            $this->addSql("UPDATE course SET duration = CONCAT(duration, ' heures') WHERE duration REGEXP '^[0-9]+$'");
            $this->addSql('ALTER TABLE news MODIFY name VARCHAR(255) NOT NULL');
            $this->addSql('ALTER TABLE user ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD last_log_at DATETIME DEFAULT NULL');
            $this->addSql('UPDATE user SET updated_at = created_at');
            $this->addSql('ALTER TABLE user ALTER updated_at DROP DEFAULT');
            return;
        }

        if ($databasePlatform instanceof PostgreSQLPlatform) {
            $this->addSql('ALTER TABLE category ALTER name TYPE VARCHAR(150), ALTER slug TYPE VARCHAR(160)');
            $this->addSql('ALTER TABLE level RENAME COLUMN prerequisite TO description');
            $this->addSql('ALTER TABLE level ALTER name TYPE VARCHAR(100), ALTER description TYPE TEXT');
            $this->addSql('ALTER TABLE course ALTER title TYPE VARCHAR(255), ALTER summary TYPE VARCHAR(500), ALTER price TYPE DOUBLE PRECISION USING price::double precision, ALTER duration TYPE VARCHAR(100) USING duration::varchar');
            $this->addSql("UPDATE course SET duration = duration || ' heures' WHERE duration ~ '^[0-9]+$'");
            $this->addSql('ALTER TABLE news ALTER name TYPE VARCHAR(255)');
            $this->addSql('ALTER TABLE "user" ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL, ADD last_log_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
            $this->addSql('UPDATE "user" SET updated_at = created_at');
            $this->addSql('ALTER TABLE "user" ALTER updated_at DROP DEFAULT');
            return;
        }

        $this->abortIf(true, sprintf('Unsupported database platform: %s', $databasePlatform::class));
    }

    public function down(Schema $schema): void
    {
        throw new IrreversibleMigration('A rollback would truncate fractional prices or discard textual course durations.');
    }

    private function rebuildSqliteTables(): void
    {
        $categoryColumns = array_map(
            static fn ($column): string => $column->getName(),
            $this->connection->createSchemaManager()->listTableColumns('category'),
        );
        $categoryDescription = in_array('description', $categoryColumns, true) ? 'description' : 'NULL';

        $this->addSql('CREATE TABLE category_new (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(150) NOT NULL, slug VARCHAR(160) NOT NULL, image VARCHAR(500) DEFAULT NULL, description CLOB DEFAULT NULL)');
        $this->addSql(sprintf('INSERT INTO category_new (id, name, slug, image, description) SELECT id, name, slug, image, %s FROM category', $categoryDescription));
        $this->addSql('DROP TABLE category');
        $this->addSql('ALTER TABLE category_new RENAME TO category');
        $this->addSql('CREATE UNIQUE INDEX uniq_category_slug ON category (slug)');

        $this->addSql('CREATE TABLE level_new (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description CLOB NOT NULL)');
        $this->addSql('INSERT INTO level_new (id, name, description) SELECT id, name, prerequisite FROM level');
        $this->addSql('DROP TABLE level');
        $this->addSql('ALTER TABLE level_new RENAME TO level');
        $this->addSql('CREATE UNIQUE INDEX uniq_level_name ON level (name)');

        $this->addSql('CREATE TABLE course_new (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(200) NOT NULL, summary VARCHAR(500) NOT NULL, description CLOB NOT NULL, price DOUBLE PRECISION NOT NULL, duration VARCHAR(100) NOT NULL, image VARCHAR(500) DEFAULT NULL, program VARCHAR(500) DEFAULT NULL, published BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INTEGER NOT NULL, level_id INTEGER NOT NULL, CONSTRAINT FK_169E6FB912469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_169E6FB95FB14BA7 FOREIGN KEY (level_id) REFERENCES level (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql("INSERT INTO course_new (id, title, slug, summary, description, price, duration, image, program, published, created_at, updated_at, category_id, level_id) SELECT id, title, slug, summary, description, CAST(price AS REAL), CAST(duration AS TEXT) || ' heures', image, program, published, created_at, updated_at, category_id, level_id FROM course");
        $this->addSql('DROP TABLE course');
        $this->addSql('ALTER TABLE course_new RENAME TO course');
        $this->addSql('CREATE UNIQUE INDEX uniq_course_slug ON course (slug)');
        $this->addSql('CREATE INDEX IDX_169E6FB912469DE2 ON course (category_id)');
        $this->addSql('CREATE INDEX IDX_169E6FB95FB14BA7 ON course (level_id)');

        $this->addSql('CREATE TABLE news_new (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, content CLOB NOT NULL, slug VARCHAR(200) NOT NULL, image VARCHAR(500) DEFAULT NULL, published BOOLEAN NOT NULL)');
        $this->addSql('INSERT INTO news_new (id, name, created_at, content, slug, image, published) SELECT id, name, created_at, content, slug, image, published FROM news');
        $this->addSql('DROP TABLE news');
        $this->addSql('ALTER TABLE news_new RENAME TO news');
        $this->addSql('CREATE UNIQUE INDEX uniq_news_slug ON news (slug)');

        $this->addSql('CREATE TABLE user_new (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, avatar VARCHAR(500) DEFAULT NULL, active BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, last_log_at DATETIME DEFAULT NULL)');
        $this->addSql('INSERT INTO user_new (id, email, roles, password, first_name, last_name, avatar, active, created_at, updated_at, last_log_at) SELECT id, email, roles, password, first_name, last_name, avatar, active, created_at, created_at, NULL FROM user');
        $this->addSql('DROP TABLE user');
        $this->addSql('ALTER TABLE user_new RENAME TO user');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_email ON user (email)');
    }
}

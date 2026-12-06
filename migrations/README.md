# Migrations

Changes to the database schema, as plain SQL files. `bin/console db:migrate` applies the files the database hasn't
seen yet, in the order of their names, and records each one in the table `schema_migrations`. In production it runs
as the post-deployment command in Coolify, in the new container:

    php /var/www/bin/console db:migrate

A failing migration makes the command (and so the deployment) fail. Coolify runs it once the new container is
healthy, so the new code already serves for a few seconds before the migrations are applied: a page that needs
a new column fails until then. Accepted, it's short.

The runner is `src/Migrations.php`, the same in wkqb-web and wkstats.

## Workflow

1. Write `migrations/NNNN-what-it-does.sql`: the next free number (`0001`, `0002`, …), then lower-case words with
   dashes. Statements are separated by `;`.
2. `ddev migrate` applies it to the DDEV database (`ddev migrate --status` lists what's pending).
3. `ddev dump-schema` writes `schema.sql` from the DDEV database. The tests build their database from it, and it
   lists the applied migrations, so a database loaded from it has none pending.
4. Commit the migration and `schema.sql` together.

Trying things by hand in the DDEV database (phpMyAdmin) is fine, but what gets committed has to come from the
migration: CI (`tools/check-migrations.php`) loads the `schema.sql` of the commit before, runs the migrations and
fails if the result isn't the new `schema.sql`. Locally: `ddev exec php tools/check-migrations.php [<git ref>]`
(default `origin/main`).

A migration that was deployed is never changed or renamed (the name is what's recorded): write a new one.

## Writing a migration

**There is no rollback.** MariaDB commits every `CREATE`, `ALTER` and `DROP` immediately. If a statement fails, the
ones before it stay applied, the migration is not recorded, and the deployment fails. You then fix the file and
deploy again, so it runs a second time on top of the half-done first run. Write it so that works:

- `ADD COLUMN IF NOT EXISTS`, `DROP COLUMN IF EXISTS`, `CREATE INDEX IF NOT EXISTS`, `DROP INDEX IF EXISTS`,
  `CREATE TABLE IF NOT EXISTS`, `DROP TABLE IF EXISTS`
- data changes that skip rows already done (`UPDATE … WHERE new_column IS NULL`)
- or a single statement per file

Data changes that must happen completely or not at all go between `START TRANSACTION;` and `COMMIT;`. Only
`INSERT`/`UPDATE`/`DELETE` there: a `CREATE`/`ALTER`/`DROP` inside commits the transaction.

**Old and new code overlap.** Make the schema work for the code before and after the deployment:

- New columns get a default (or allow `NULL`), so the old code's `INSERT`s still work.
- Remove a column or table only in a later deployment, once no deployed code uses it any more. Renaming is the same:
  add the new one, copy, switch the code, then drop the old one later.

**Big tables block.** An `ALTER` on a table with millions of rows can take minutes. Ask MariaDB not to lock it,
so it fails at once instead of blocking the site if it can't:

    ALTER TABLE `logins` ADD INDEX IF NOT EXISTS `example` (`l_server`), ALGORITHM=INPLACE, LOCK=NONE;

**Example**: the embed keys of 2026 (`u_embed_key`), written as migrations. `0001-add-embed-keys.sql`, deployed
with the code that sets the key for new accounts:

    ALTER TABLE `userData` ADD COLUMN IF NOT EXISTS `u_embed_key` char(32) DEFAULT NULL;
    UPDATE `userData` SET `u_embed_key` = MD5(CONCAT_WS('%', `u_nick`, `u_server`, `u_chat`)) WHERE `u_embed_key` IS NULL;
    CREATE UNIQUE INDEX IF NOT EXISTS `embed_key` ON `userData` (`u_embed_key`);

`0002-require-embed-keys.sql`, in a later deployment (before it, the old code could still create accounts without
a key):

    UPDATE `userData` SET `u_embed_key` = MD5(CONCAT_WS('%', `u_nick`, `u_server`, `u_chat`)) WHERE `u_embed_key` IS NULL;
    ALTER TABLE `userData` MODIFY `u_embed_key` char(32) NOT NULL;

# Migrations

Changes to the database schema, as plain SQL files. `bin/console db:migrate` applies the files the database hasn't
seen yet, in the order of their names, and records each one in the table `schema_migrations`. In production it runs
as the post-deployment command in Coolify, in the new container:

    php /var/www/bin/console db:migrate

Coolify runs the command after the new container is healthy. A migration error fails the deployment,
but the new container may already be serving requests.

The runner is `WkProjects\WebCore\Migrations` in `wkprojects/web-core`.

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

**Old and new code usually overlap.** Make the schema work for the code before and after the deployment:

- New columns get a default (or allow `NULL`), so the old code's `INSERT`s still work.
- Remove a column or table only in a later deployment, once no deployed code uses it any more. Renaming is the same:
  add the new one, copy, switch the code, then drop the old one later.

**Big tables block.** An `ALTER` on a table with millions of rows can take minutes. Ask MariaDB not to lock it,
so it fails at once instead of blocking the site if it can't:

    ALTER TABLE `logins` ADD INDEX IF NOT EXISTS `example` (`l_server`), ALGORITHM=INPLACE, LOCK=NONE;

### Example of adding embed keys

Deploy `0001-add-embed-keys.sql` with the code that generates a key for each new chat.

    ALTER TABLE `chats` ADD COLUMN IF NOT EXISTS `embed_key` char(32) DEFAULT NULL;
    UPDATE `chats` SET `embed_key` = LOWER(HEX(RANDOM_BYTES(16))) WHERE `embed_key` IS NULL;
    CREATE UNIQUE INDEX IF NOT EXISTS `embed_key` ON `chats` (`embed_key`);

Once all running versions generate keys, fill any remaining gaps and require a key in `0002-require-embed-keys.sql`.

    UPDATE `chats` SET `embed_key` = LOWER(HEX(RANDOM_BYTES(16))) WHERE `embed_key` IS NULL;
    ALTER TABLE `chats` MODIFY `embed_key` char(32) NOT NULL;

## Ownership and bans

User and chat IDs are independent. `news.n_author` refers to a user. Featured chats and logins
refer to chats, with ID 0 reserved for anonymized logins. The UI shows the lowest linked chat ID.
Every chat's master must have a `user_chats` row. Account deletion is refused for a shared chat's
master. Deleting a co-manager preserves shared chats. Deleting the last manager removes the chat
and anonymizes its logins. Cleanup removes users only when their last chat disappears.

Any nonzero `users.banned` blocks login and ends existing sessions at the next check. Only
`chats.banned = 0` permits counting. Set one flag by verified ID for an independent restriction.
For a full ban or unban, inspect all links for the user and chat first. Review the impact on other
managers and chats. Set `@uid` and `@cid` to the verified pair, and `@flag` to 1 to ban or 0 to lift
the ban. Run the following interactively in one connection. Roll back if any locked row is absent
or differs from the intended pair.

```sql
START TRANSACTION;
SELECT id, nick, banned FROM users WHERE id = @uid FOR UPDATE;
SELECT id, server, chat, master_id, banned FROM chats WHERE id = @cid FOR UPDATE;
SELECT user_id, chat_id FROM user_chats WHERE user_id = @uid AND chat_id = @cid FOR UPDATE;
-- Continue only after verifying all three results.
UPDATE users SET banned = @flag WHERE id = @uid;
UPDATE chats SET banned = @flag WHERE id = @cid;
COMMIT;
```

## Manual password changes

Prefer the reset link from `/passwort` if the account has an e-mail address. A password replaced by hand must
also increment `password_version`, or existing sessions stay logged in, and clear both reset fields, or an
open reset link keeps working. Do it in one statement, with a hash from web-core's `Password::hash()`. The last
two fields lift a login lockout, as a normal reset does.

```sql
UPDATE users
SET password = '<new hash>', password_version = password_version + 1,
    reset_hash = NULL, reset_expires = NULL,
    login_failures = 0, login_locked_until = NULL
WHERE id = @uid;
```

# Migrations

Changes to the database schema, as plain SQL files. `bin/console db:migrate` applies the files the database hasn't
seen yet, in the order of their names, and records each one in the table `schema_migrations`. In production it runs
as the post-deployment command in Coolify, in the new container:

    php /var/www/bin/console db:migrate

A failing migration fails the deployment. Coolify runs the command after the new container is healthy,
so it can receive traffic before the migration completes. **Keep both versions offline for 0008–0010.**
Follow the [account upgrade](#account-upgrade-00080010) below.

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

**Example**: the embed keys of 2026 (`u_embed_key`), written as migrations. `0001-add-embed-keys.sql`, deployed
with the code that sets the key for new accounts:

    ALTER TABLE `userData` ADD COLUMN IF NOT EXISTS `u_embed_key` char(32) DEFAULT NULL;
    UPDATE `userData` SET `u_embed_key` = MD5(CONCAT_WS('%', `u_nick`, `u_server`, `u_chat`)) WHERE `u_embed_key` IS NULL;
    CREATE UNIQUE INDEX IF NOT EXISTS `embed_key` ON `userData` (`u_embed_key`);

`0002-require-embed-keys.sql`, in a later deployment (before it, the old code could still create accounts without
a key):

    UPDATE `userData` SET `u_embed_key` = MD5(CONCAT_WS('%', `u_nick`, `u_server`, `u_chat`)) WHERE `u_embed_key` IS NULL;
    ALTER TABLE `userData` MODIFY `u_embed_key` char(32) NOT NULL;

## Account upgrade 0008–0010

This release (3a) needs a maintenance window. The old version writes `userData` and `resetRequests`.
The new one uses `users`, `chats`, `user_chats` and `reset_requests`. Existing sessions require a fresh
login. **Counting requests during maintenance are lost.** Keep both legacy tables frozen for recovery.
The next release (3b) can retire them once verification is complete, all legacy access has ended and
the rollback window has closed. Only then add 0011, remove the audit command and regenerate the dump.

### Rehearsal and nickname audit

1. Rehearse on MariaDB 12.3 with the candidate image, the previous image and a private copy of the
   database. Use separate credentials, a private `COOLIFY_URL` and a mail sink. Disable scheduled
   jobs and live integrations before starting. Set `WEBKICKS_FETCH_URL` to a test service. Start with
   `COUNTING=0`. Use a disposable database for write tests. Loading `schema.sql` or running `ddev seed`
   overwrites data.
2. Run `php /var/www/bin/console db:audit-nicks` from the **candidate** against the legacy database
   before scheduling and again with writers stopped. The command needs temporary table privileges.
   It uses web-core's PHP normalization on every name, including NULs, then groups **all** results
   under `utf8mb4_general_ci`. It reports user IDs and flags, leaves the source unchanged and exits
   nonzero for any change, empty name or collision. Each collision group is named by its lowest ID.
3. Save a private recovery mapping of IDs and original bytes (`SELECT u_id, HEX(u_nick) FROM userData`).
   Resolve empty names and collisions with the affected users. Apply agreed names and unambiguous trims
   by ID to `userData.u_nick`, notify affected users and repeat until the audit reports zero issues.
   Migration 0008 also rejects empty or untrimmed names. It copies audited names exactly.
4. Rehearse the forward and reverse steps below. On a disposable migrated instance, test login,
   registration, `/ucp`, `/statistik`, `/codes` and both embed formats. Enable counting there and
   exercise `/__count.php`. Test password changes with two tabs and another session. Request a reset,
   run `cron:password-resets` with the mail sink, use the captured link and verify it works only once.

### Cutover

1. Announce the interruption. Serve HTTP 503 with `Retry-After` at the proxy on every public hostname,
   including `/__count.php`, `/textausgabe/*` and `/graphic/*`. Test coverage externally across container
   replacement and confirm a private, database-independent health check. If unavailable, stop the app,
   keep public routing disabled and use one isolated migration job with the normal DB configuration.
2. Pause and drain requests, external writers, competing deployments, `cron:password-resets`,
   `cron:cleanup-chats`, `cron:chatderwoche` and `cron:cleanup-sessions`. Update external SQL for bans,
   reporting, news and monitoring. Verify the database, schema and migration ledger through 0007.
   Repeat the audit. Record row counts, next IDs and indexes. Save a consistent backup and verify it
   restores. Keep the previous image available.
3. Use **one** runner. Observe Coolify's `php /var/www/bin/console db:migrate` under maintenance or
   run it in the isolated job with the deploy hook disabled. Stop on any error. Strict SQL mode is
   required. The two column renames use `WAIT 2`, `ALGORITHM=INSTANT` and `LOCK=NONE`.
4. Before **any** application writes, run `php /var/www/bin/console db:migrate --status` and check
   the exact filenames in `schema_migrations`. Run [verify.sql](../tools/account-migration/verify.sql)
   from the checkout in a SQL client against the frozen database. All three results must be zero.
   Independently compare these counts and next IDs against the baseline. The first four counts must
   agree, as must the last two. Both new counters must be at least the old next ID and greater than
   the highest surviving ID, including when the newest account had been deleted.

```sql
SELECT (SELECT COUNT(*) FROM userData) AS old_accounts, (SELECT COUNT(*) FROM users) AS users,
       (SELECT COUNT(*) FROM chats) AS chats, (SELECT COUNT(*) FROM user_chats) AS links,
       (SELECT COUNT(*) FROM resetRequests) AS old_queue, (SELECT COUNT(*) FROM reset_requests) AS new_queue;
SELECT TABLE_NAME, AUTO_INCREMENT FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('userData','users','chats');
```

5. Compare `SHOW CREATE TABLE` and `SHOW INDEX` with [schema.sql](../schema.sql). Verify engines,
   defaults, types, the virtual `mail_key`, unique keys, reset index, `chat_name` check and memberships.
   Check `cotd.c_chat_id` and `logins.l_chat_id` replaced the old names. Compare all four secondary
   indexes on `logins` in their original column order and confirm the rows are intact.
6. Keep production probes read-only. Even a login writes state. Only after every check passes, retire
   old containers, confirm health, reopen traffic and restart jobs. Record when writes resumed.
   Monitor login errors, reset processing, counting and cleanup.

### Ownership and bans

IDs match only for the initial copy. `news.n_author` refers to a user. Featured chats and logins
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

### Manual password changes

Prefer the reset link from `/passwort` if the account has an e-mail address. A password replaced by hand must
also increment `password_version`, or existing sessions stay logged in, and clear both reset fields, or an
open reset link keeps working. Do it in one statement, with a hash from web-core's `Password::hash()`. The last
two fields lift a login lockout, as a normal reset does. SQL written for `userData.u_pass` no longer has any
effect on logins.

```sql
UPDATE users
SET password = '<new hash>', password_version = password_version + 1,
    reset_hash = NULL, reset_expires = NULL,
    login_failures = 0, login_locked_until = NULL
WHERE id = @uid;
```

### Recovery

Keep routing, jobs and deployment hooks paused, stop the candidate and check that no runner remains.
Preserve the observed state. **If any application writes occurred after backup**, take a fresh snapshot
and prefer a forward fix. Reversing the schema or restoring in place can discard credentials, edits,
deletions, new logins or queue changes. Restore separately if needed, reconcile intervening writes and
external effects, prevent replay of reset links or mail, then switch the image and database together.

While still frozen and before any application writes, use the applicable procedure below.

- **Failed copy before commit.** Confirm rollback and close the failed connection before more DDL.
  Verify any targets already created have the expected definitions and are empty. Fix the cause and
  rerun the migration. Never truncate nonempty targets to make the copy run again.
- **Committed copy without a ledger entry.** Check the untouched source, all four target definitions,
  [verify.sql](../tools/account-migration/verify.sql), counts and counters as above. Only if they
  match exactly, 0008 is absent and no later migration ran, record the copy once with
  `INSERT INTO schema_migrations (name) VALUES ('0008-split-users-and-chats.sql');` and resume.
- **Interrupted rename.** Inspect the metadata lock and compare the affected table with the exact
  pre-step or post-step definition, including indexes. Both column names present, neither present,
  or an unexpected definition require investigation. A committed rename can be replayed. Rerun
  `db:migrate` and repeat all verification.
- **Return to the previous image.** Confirm the two source tables are current and every object to
  remove belongs to this upgrade. Review which steps ran and use
  [reverse.sql](../tools/account-migration/reverse.sql) from the checkout. Stop on errors. Verify
  restored columns, indexes, data and counters before removing only the reversed migration records
  below. Verify the old ledger and redeploy the previous image. If the state is ambiguous or reversal
  fails, restore the verified backup.

```sql
DELETE FROM schema_migrations
WHERE name IN ('0008-split-users-and-chats.sql', '0009-rename-cotd-chat-id.sql', '0010-rename-logins-chat-id.sql');
```

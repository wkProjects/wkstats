<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Database;
use WkProjects\WebCore\StaleAccountException;
use WkProjects\WebCore\Users;
use wkprojects\wkapi\ChatName;

/** Chat registration, profile changes and ownership. */
final readonly class Accounts
{
    /**
     * What the forms say about a value another account already has, by unique key. The forms check
     * first; the keys catch what two requests at the same time both got past the check with (DuplicateKeyException).
     * Like the keys, the checks ignore case: a Webkicks chat exists in one capitalisation only, and e-mail
     * addresses are case-insensitive in practice.
     */
    public const TAKEN = [
        Users::KEY_NICK => 'Der Nickname ist bereits vergeben.',
        Users::KEY_MAIL => 'Diese E-Mail-Adresse wird bereits verwendet.',
        'chat' => 'Für diesen Chat gibt es schon einen Account.',
    ];

    /**
     * The chat from what someone entered at registration: the bare name, or the chat's address with or
     * without "https://", the server, slashes around it and a trailing path ("server1.webkicks.de/kaffee/chat_st/").
     * The name in lower case, as Webkicks creates chats (ChatName::normalize() of wkAPI, see webkicks.md).
     *
     * @return array{server: ?int, name: string}|null server: from the address, if it contains one;
     *         null if no valid chat name can be found
     */
    public static function parseChat(string $input): ?array
    {
        $input = trim($input);
        $server = null;
        if (preg_match('~^(?:https?://)?(?:server([0-9])\.)?webkicks\.de/(.*)$~i', $input, $m)) {
            $server = $m[1] !== '' ? (int)$m[1] : null;
            $input = $m[2];
        }
        $name = ChatName::normalize(explode('/', trim($input, '/'))[0]);
        return $name === null ? null : ['server' => $server, 'name' => $name];
    }

    public Users $users;

    public function __construct(private Database $db)
    {
        $this->users = new Users($db);
    }

    public function chatExists(int $server, string $chat): bool
    {
        return $this->db->exists('SELECT 1 FROM chats WHERE server = ? AND chat = ?', [$server, $chat]);
    }

    /** The password was confirmed outside this transaction. Recheck both the account and access before saving. */
    public function saveProfile(int $userId, int $chatId, string $expectedMail, int $version, ProfileForm $form): void
    {
        $this->db->transaction(function () use ($userId, $chatId, $expectedMail, $version, $form): void {
            $this->users->updateAccount($userId, $form->email, $expectedMail, $version);
            if ($form->newPassword !== null) {
                $this->users->changePassword($userId, $form->newPassword, $version);
            }
            $this->db->query('UPDATE users SET style = ? WHERE id = ?', [$form->style, $userId]);

            if (!$this->db->exists('SELECT id FROM chats WHERE id = ? FOR UPDATE', [$chatId])
                || !$this->db->exists('SELECT 1 FROM user_chats WHERE user_id = ? AND chat_id = ? FOR UPDATE', [$userId, $chatId])) {
                throw new StaleAccountException('Chat access changed');
            }
            $this->db->query(
                'UPDATE chats SET invisible = ?, page = ?, title = ?, name = ? WHERE id = ?',
                [(int)$form->invisible, $form->page, $form->title, $form->name, $chatId],
            );
            if ($form->reset) {
                $this->db->query('UPDATE chats SET counting_since = UNIX_TIMESTAMP() WHERE id = ?', [$chatId]);
                $this->anonymizeLogins($chatId);
            }
        });
    }

    /**
     * Cleanup removes the chat for all managers and deletes only accounts left without a chat.
     * With an activity limit, recheck after locking. A login may have arrived during the Webkicks checks.
     */
    public function deleteChat(int $chatId, ?int $inactiveDays = null): bool
    {
        $chat = $this->db->one('SELECT id, server, chat FROM chats WHERE id = ?', [$chatId]);
        if ($chat === null) {
            return false;
        }
        $discover = fn (): array => $this->managers($chatId);
        return $this->withStableMembership($discover, function (array $users) use ($chat, $chatId, $inactiveDays): ?bool {
            foreach ($users as $id) {
                $this->db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$id]);
            }
            if ($this->lockChat($chat) === null) {
                return false;
            }
            if ($this->managers($chatId, lock: true) !== $users) {
                return null;
            }
            if ($inactiveDays !== null && $this->db->exists(
                'SELECT 1 FROM logins WHERE l_chat_id = ? AND l_timestamp > NOW() - INTERVAL ? DAY LIMIT 1 FOR UPDATE',
                [$chatId, $inactiveDays],
            )) {
                return false;
            }
            $this->db->query('DELETE FROM user_chats WHERE chat_id = ?', [$chatId]);
            $this->removeChat($chatId);
            foreach ($users as $id) {
                if (!$this->db->exists('SELECT 1 FROM user_chats WHERE user_id = ? LIMIT 1 FOR UPDATE', [$id])) {
                    $this->users->delete($id);
                }
            }
            return true;
        });
    }

    /** Refuse before any writes if a shared chat would lose its master. */
    public function deleteUser(int $userId, int $version, string $expectedMail): bool
    {
        $discover = fn (): array => $this->db->all(
            'SELECT c.id, c.server, c.chat FROM user_chats uc JOIN chats c ON c.id = uc.chat_id
             WHERE uc.user_id = ? ORDER BY c.id',
            [$userId],
        );
        return $this->withStableMembership($discover, function (array $chats) use ($userId, $version, $expectedMail): ?bool {
            // Passing the same mail twice checks and locks the account without changing it.
            $this->users->updateAccount($userId, $expectedMail, $expectedMail, $version);
            $masters = [];
            foreach ($chats as $chat) {
                $master = $this->lockChat($chat);
                if ($master === null) {
                    return null;
                }
                $masters[$chat['id']] = $master;
            }
            $links = $this->db->all('SELECT chat_id FROM user_chats WHERE user_id = ? ORDER BY chat_id FOR UPDATE', [$userId]);
            if (array_column($links, 'chat_id') !== array_keys($masters)) {
                return null;
            }

            $orphaned = [];
            foreach ($masters as $chatId => $master) {
                $managers = $this->managers($chatId, lock: true);
                if (!in_array($master, $managers, true)) {
                    throw new StaleAccountException('Missing chat master');
                }
                if (count($managers) === 1) {
                    $orphaned[] = $chatId;
                } elseif ($master === $userId) {
                    return false;
                }
            }
            $this->db->query('DELETE FROM user_chats WHERE user_id = ?', [$userId]);
            $this->users->delete($userId);
            foreach ($orphaned as $chatId) {
                $this->removeChat($chatId);
            }
            return true;
        });
    }

    /**
     * Discover IDs, then lock users by ID, chats by ID and finally their links. If a locking read finds a
     * different set, return null before writing and start with a fresh snapshot and lock order.
     * Discovery must be outside the transaction. A snapshot taken before waiting for Counter's lock can
     * cause MariaDB to reject anonymizing the newly committed login (error 1020).
     *
     * @template T
     * @param callable(): list<T> $discover
     * @param callable(list<T>): ?bool $work
     */
    private function withStableMembership(callable $discover, callable $work): bool
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $candidates = $discover();
            $result = $this->db->transaction(static fn (): ?bool => $work($candidates));
            if ($result !== null) {
                return $result;
            }
        }
        throw new StaleAccountException('Chat memberships changed repeatedly');
    }

    /**
     * Lock through the same unique key as Counter before DELETE needs both that key and the primary key.
     * @param array<string, mixed> $chat
     * @return int|null Current master, or null if the chat disappeared or was re-registered
     */
    private function lockChat(array $chat): ?int
    {
        $row = $this->db->one('SELECT id, master_id FROM chats WHERE server = ? AND chat = ? FOR UPDATE', [$chat['server'], $chat['chat']]);
        return $row !== null && $row['id'] === $chat['id'] ? $row['master_id'] : null;
    }

    /** @return list<int> */
    private function managers(int $chatId, bool $lock = false): array
    {
        $sql = 'SELECT user_id FROM user_chats WHERE chat_id = ? ORDER BY user_id';
        return array_column($this->db->all($sql . ($lock ? ' FOR UPDATE' : ''), [$chatId]), 'user_id');
    }

    /** The chat is already locked and all its links are gone. */
    private function removeChat(int $chatId): void
    {
        $this->db->query('DELETE FROM chats WHERE id = ?', [$chatId]);
        $this->anonymizeLogins($chatId);
    }

    /** Keep server, guest status and time for /mediadaten, as promised on the Datenschutz page. */
    private function anonymizeLogins(int $chatId): void
    {
        $this->db->query("UPDATE logins SET l_chat_id = 0, l_cid = '', l_user = '' WHERE l_chat_id = ?", [$chatId]);
    }
}

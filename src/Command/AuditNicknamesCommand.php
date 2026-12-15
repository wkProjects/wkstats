<?php

declare(strict_types=1);

namespace WkStats\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use WkProjects\WebCore\Database;
use WkProjects\WebCore\Users;

/** Preflight for 0008. Compare bytes in PHP and group all normalized names under the destination collation. */
#[AsCommand('db:audit-nicks', 'Prüft vor Migration 0008 alle Nicknamen in userData, ohne sie zu ändern')]
final readonly class AuditNicknamesCommand
{
    public function __construct(private Database $db)
    {
    }

    public function __invoke(OutputInterface $output): int
    {
        $this->db->query('CREATE TEMPORARY TABLE nick_audit (
            id int PRIMARY KEY, nick varchar(20) COLLATE utf8mb4_general_ci NOT NULL, changed tinyint NOT NULL
        )');
        try {
            $insert = $this->db->pdo()->prepare('INSERT INTO nick_audit VALUES (?, ?, ?)');
            foreach ($this->db->query('SELECT u_id, u_nick FROM userData') as $row) {
                $nick = Users::normalizeNick($row['u_nick']);
                $insert->execute([$row['u_id'], $nick, (int)($nick !== $row['u_nick'])]);
            }
            $issues = $this->db->all('SELECT * FROM (
                SELECT id, changed, LENGTH(nick) = 0 AS is_empty,
                    COUNT(*) OVER (PARTITION BY nick) AS copies, MIN(id) OVER (PARTITION BY nick) AS first_id
                FROM nick_audit
            ) a WHERE changed OR is_empty OR copies > 1 ORDER BY first_id, id');
        } finally {
            $this->db->query('DROP TEMPORARY TABLE nick_audit');
        }

        // Report IDs only. Neither control characters nor personal data belong in the deployment log.
        foreach ($issues as $row) {
            $flags = [];
            if ($row['changed']) {
                $flags[] = 'geändert';
            }
            if ($row['is_empty']) {
                $flags[] = 'leer';
            }
            if ($row['copies'] > 1) {
                $flags[] = 'Kollision in Gruppe ' . $row['first_id'];
            }
            $output->writeln('u_id ' . $row['id'] . ' – ' . implode(', ', $flags));
        }
        $output->writeln(count($issues) . ' Nicknamen zu prüfen.');
        return $issues === [] ? Command::SUCCESS : Command::FAILURE;
    }
}

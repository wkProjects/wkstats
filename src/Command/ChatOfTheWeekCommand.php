<?php

declare(strict_types=1);

namespace WkStats\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use WkStats\App;

/** Picks a random visible chat with logins in the last 30 days as chat of the week (FeaturedChat). Run it once a week. */
#[AsCommand('cron:chatderwoche', 'Wählt einen zufälligen sichtbaren Chat mit Logins in den letzten 30 Tagen als Chat der Woche')]
final class ChatOfTheWeekCommand
{
    public function __construct(private readonly App $app)
    {
    }

    public function __invoke(OutputInterface $output): int
    {
        $chosen = $this->app->db->query("INSERT INTO `cotd` (`c_chat_id`, `c_time`)
            SELECT l_chat_id, UNIX_TIMESTAMP() FROM logins INNER JOIN chats ON logins.l_chat_id = chats.id
            WHERE logins.l_chat_id != 0 AND chats.invisible != 1 AND l_timestamp > NOW() - INTERVAL 30 DAY
            GROUP BY l_chat_id ORDER BY RAND() LIMIT 1")->rowCount();
        // No such chat: nothing is inserted, the start page keeps the previous one
        $output->writeln($chosen === 1 ? 'Chat der Woche gewählt.' : 'Kein sichtbarer Chat mit Logins in den letzten 30 Tagen, nichts geändert.');
        return Command::SUCCESS;
    }
}

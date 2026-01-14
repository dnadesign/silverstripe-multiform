<?php

namespace SilverStripe\MultiForm\Tasks;

use SilverStripe\Dev\BuildTask;
use SilverStripe\MultiForm\Models\MultiFormSession;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Task to clean out all {@link MultiFormSession} objects from the database.
 *
 * Setup Instructions:
 * You need to create an automated task for your system (cronjobs on unix)
 * which triggers the process() method through cli-script.php:
 * `sake tasks:multiform-purge-task`
 * or via browser:
 * `/dev/tasks/MultiFormPurgeTask`
 */
class MultiFormPurgeTask extends BuildTask
{
    /**
     * Days after which sessions expire and
     * are automatically deleted.
     */
    private static int $session_expiry_days = 7;

    private static string $segment = 'multiform-purge-task';

    protected string $title = 'MultiForm Session Purge Task';

    protected static string $description = 'Clean out expired MultiFormSession objects from the database';

    /**
     * CLI execution method
     */
    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $sessions = $this->getExpiredSessions();
        $delCount = 0;
        if ($sessions) {
            foreach ($sessions as $session) {
                $session->delete();
                $delCount++;
            }
        }

        $expiryDays = $this->config()->get('session_expiry_days');
        $output->writeln(
            "<info>{$delCount} session record(s) deleted that were older than {$expiryDays} days.</info>"
        );
        return 0;
    }

    /**
     * Return all MultiFormSession database records that are older than
     * the days specified in $session_expiry_days
     */
    protected function getExpiredSessions(): DataList
    {
        return DataObject::get(
            MultiFormSession::class,
            "DATEDIFF(NOW(), \"MultiFormSession\".\"Created\") > " . $this->config()->get('session_expiry_days')
        );
    }
}

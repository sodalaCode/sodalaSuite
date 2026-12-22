<?php

namespace wcf\system\cronjob;

use wcf\data\cronjob\Cronjob;
use wcf\data\file\FileEditor;
use wcf\data\file\temporary\FileTemporary;
use wcf\data\file\temporary\FileTemporaryEditor;
use wcf\data\object\type\ObjectTypeCache;
use wcf\system\WCF;

/**
 * Deletes orphaned files.
 *
 * @author Alexander Ebert
 * @copyright 2001-2024 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since 6.1
 */
class FileCleanUpCronjob extends AbstractCronjob
{
    /**
     * Uploads that have been started more than 24 hours ago are considered to
     * be abandoned.
     */
    private const TEMPORARY_FILE_LIFETIME = 86_400;

    #[\Override]
    public function execute(Cronjob $cronjob)
    {
        parent::execute($cronjob);

        $this->pruneTemporaryFiles();

        $sql = "SELECT  fileID
                FROM    wcf1_file
                WHERE   objectTypeID IS NULL";
        $statement = WCF::getDB()->prepare($sql, 1_000);
        $statement->execute();
        $fileIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);

        if (\MODULE_CONTACT_FORM && \CONTACT_FORM_PRUNE_ATTACHMENTS > 0) {
            $fileIDs = \array_merge($fileIDs, $this->getOldContactFileIDs());
        }

        if ($fileIDs === []) {
            return;
        }

        FileEditor::deleteAll($fileIDs);
    }

    /**
     * Deletes uploads that were started but never completed.
     */
    private function pruneTemporaryFiles(): void
    {
        $sql = "SELECT  *
                FROM    wcf1_file_temporary
                WHERE   time < ?";
        $statement = WCF::getDB()->prepare($sql, 1_000);
        $statement->execute([
            \TIME_NOW - self::TEMPORARY_FILE_LIFETIME,
        ]);

        $identifiers = [];
        foreach ($statement->fetchObjects(FileTemporary::class) as $fileTemporary) {
            @\unlink($fileTemporary->getPathname());
            $identifiers[] = $fileTemporary->identifier;
        }

        if ($identifiers !== []) {
            FileTemporaryEditor::deleteAll($identifiers);
        }
    }

    /**
     * @return int[]
     */
    private function getOldContactFileIDs(): array
    {
        $sql = "SELECT  fileID
                FROM    wcf1_file
                WHERE   objectTypeID = ?
                    AND uploadTime IS NOT NULL
                    AND uploadTime < ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            ObjectTypeCache::getInstance()
                ->getObjectTypeIDByName('com.woltlab.wcf.file', 'com.woltlab.wcf.contact.form'),
            \TIME_NOW - (\CONTACT_FORM_PRUNE_ATTACHMENTS * 86_400),
        ]);

        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }
}

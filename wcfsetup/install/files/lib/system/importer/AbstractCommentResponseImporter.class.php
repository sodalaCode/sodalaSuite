<?php

namespace wcf\system\importer;

use wcf\data\comment\Comment;
use wcf\data\comment\CommentEditor;
use wcf\data\comment\response\CommentResponse;
use wcf\data\comment\response\CommentResponseEditor;

/**
 * Imports comment responses.
 *
 * @author  Tim Duesterhus, Marcel Werk
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 */
class AbstractCommentResponseImporter extends AbstractImporter
{
    /**
     * @inheritDoc
     */
    protected $className = CommentResponse::class;

    /**
     * object type name
     * @var string
     */
    protected $objectTypeName = '';

    /**
     * @inheritDoc
     */
    public function import($oldID, array $data, array $additionalData = [])
    {
        $data['userID'] = ImportHandler::getInstance()->getNewID('com.woltlab.wcf.user', $data['userID']);

        $data['commentID'] = ImportHandler::getInstance()->getNewID($this->objectTypeName, $data['commentID']);
        if (!$data['commentID']) {
            return 0;
        }

        $response = CommentResponseEditor::create($data);

        // Disabled responses must not appear in `responseIDs`, these are visible for everyone.
        $commentEditor = new CommentEditor(new Comment($response->commentID));
        $commentEditor->updateResponseIDs();
        $commentEditor->updateResponses();
        $commentEditor->updateUnfilteredResponseIDs();
        $commentEditor->updateUnfilteredResponses();

        return $response->responseID;
    }
}

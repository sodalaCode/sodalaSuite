<?php

namespace wcf\system\user\activity\event;

use wcf\data\article\content\ArticleContentList;
use wcf\data\article\ViewableArticleList;
use wcf\system\cache\runtime\ViewableCommentRuntimeCache;
use wcf\system\SingletonFactory;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * User activity event implementation for article comments.
 *
 * @author  Marcel Werk
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since   3.0
 */
class ArticleCommentUserActivityEvent extends SingletonFactory implements IUserActivityEvent
{
    /**
     * @inheritDoc
     */
    public function prepare(array $events)
    {
        if (!\MODULE_ARTICLE) {
            return;
        }

        $commentIDs = [];
        foreach ($events as $event) {
            $commentIDs[] = $event->objectID;
        }

        // fetch comments
        $comments = ViewableCommentRuntimeCache::getInstance()->getObjects($commentIDs);

        // fetch articles
        $articleContentIDs = [];
        foreach ($comments as $comment) {
            $articleContentIDs[] = $comment->objectID;
        }

        $articles = $articleContentToArticle = [];
        if (!empty($articleContentIDs)) {
            $articleList = new ViewableArticleList();
            $articleList->getConditionBuilder()->add(
                "article.articleID IN (
                    SELECT  articleID
                    FROM    wcf1_article_content
                    WHERE   articleContentID IN (?)
                )",
                [$articleContentIDs]
            );
            $articleList->readObjects();
            foreach ($articleList as $article) {
                $articles[$article->articleID] = $article;
            }

            // The comments may belong to any language version of the article, not just
            // to the one that is displayed to the current user.
            $articleContentList = new ArticleContentList();
            $articleContentList->setObjectIDs($articleContentIDs);
            $articleContentList->readObjects();
            foreach ($articleContentList as $articleContent) {
                if (isset($articles[$articleContent->articleID])) {
                    $articleContentToArticle[$articleContent->articleContentID] = $articleContent->articleID;
                }
            }
        }

        // set message
        foreach ($events as $event) {
            if (isset($comments[$event->objectID])) {
                // short output
                $comment = $comments[$event->objectID];
                if (isset($articleContentToArticle[$comment->objectID])) {
                    $article = $articles[$articleContentToArticle[$comment->objectID]];

                    // check permissions
                    if (!$article->canRead() || !$article->enableComments) {
                        continue;
                    }
                    $event->setIsAccessible();

                    $event->setTitle(WCF::getLanguage()->getDynamicVariable('wcf.article.recentActivity.articleComment', [
                        'article' => $article,
                        'commentID' => $comment->commentID,
                        'author' => $event->getUserProfile(),
                    ]));
                    $event->setDescription(
                        StringUtil::encodeHTML(
                            StringUtil::truncate($comment->getPlainTextMessage(), 500)
                        ),
                        true
                    );
                    $event->setLink($comment->getLink());

                    continue;
                }
            }

            $event->setIsOrphaned();
        }
    }
}

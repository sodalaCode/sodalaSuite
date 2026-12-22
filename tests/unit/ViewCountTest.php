<?php

namespace tests\unit;

use tests\TestCase;
use wcf\data\DatabaseObjectList;
use wcf\data\user\UserList;
use wcf\system\gridView\AbstractGridView;
use wcf\system\gridView\GridViewColumn;
use wcf\system\listView\AbstractListView;

/**
 * Counting the objects is the most expensive query of large lists.
 */
final class ViewCountTest extends TestCase
{
    public function testGridViewCountsRowsOnce(): void
    {
        $list = $this->createObjectList();
        $gridView = new class ($list) extends AbstractGridView {
            public function __construct(private readonly DatabaseObjectList $list)
            {
                $this->addColumns([GridViewColumn::for('userID')->titleColumn()->sortable()]);
                $this->setDefaultSortField('userID');
                $this->setPageNo(2);
            }

            #[\Override]
            protected function createObjectList(): DatabaseObjectList
            {
                return $this->list;
            }
        };

        $this->assertSame(3, $gridView->countPages());
        $this->assertSame(2, $gridView->getPageNo());
        $this->assertSame(1, $list->count);
    }

    public function testListViewCountsItemsOnce(): void
    {
        $list = $this->createObjectList();
        $listView = new class ($list) extends AbstractListView {
            public function __construct(private readonly DatabaseObjectList $list)
            {
                $this->setDefaultSortField('userID');
                $this->setPageNo(9);
            }

            #[\Override]
            protected function createObjectList(): DatabaseObjectList
            {
                return $this->list;
            }

            #[\Override]
            public function renderItems(): string
            {
                return '';
            }
        };

        $this->assertSame(3, $listView->countPages());
        $this->assertSame(3, $listView->getPageNo(), 'The last page is shown if the page does not exist');
        $this->assertSame(1, $list->count);
    }

    /**
     * @return DatabaseObjectList&object{count: int}
     */
    private function createObjectList(): DatabaseObjectList
    {
        return new class extends UserList {
            public int $count = 0;

            #[\Override]
            public function countObjects()
            {
                $this->count++;

                return 60;
            }
        };
    }
}

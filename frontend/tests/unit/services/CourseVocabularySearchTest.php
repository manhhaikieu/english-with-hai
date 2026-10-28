<?php

namespace frontend\tests\unit\services;

use backend\models\CourseVocabularySearch;
use common\models\Course;
use common\models\Word;
use PHPUnit\Framework\TestCase;

class CourseVocabularySearchTest extends TestCase
{
    public function testBuildsIndependentCourseAndLibraryPagination(): void
    {
        $course = new class extends Course {
            public function __get($name)
            {
                return $name === 'id' ? 6 : parent::__get($name);
            }

            public function getWords()
            {
                return Word::find()->alias('word');
            }
        };
        $search = new CourseVocabularySearch($course);
        $search->loadFilters([
            'q' => '  ability  ',
            'available_q' => '  account  ',
        ]);

        $courseProvider = $search->getCourseWordProvider();
        $availableProvider = $search->getAvailableWordProvider();

        $this->assertSame('ability', $search->q);
        $this->assertSame('account', $search->available_q);
        $this->assertSame(25, $courseProvider->getPagination()->getPageSize());
        $this->assertSame('word-page', $courseProvider->getPagination()->pageParam);
        $this->assertSame(10, $availableProvider->getPagination()->getPageSize());
        $this->assertSame('available-page', $availableProvider->getPagination()->pageParam);
    }
}

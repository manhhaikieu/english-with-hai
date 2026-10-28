<?php

namespace backend\models;

use common\models\Course;
use common\models\Word;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;

/**
 * Builds the two vocabulary lists displayed on the course detail page.
 */
class CourseVocabularySearch extends Model
{
    /** @var string Search term for words already attached to the course. */
    public $q = '';

    /** @var string Search term for words available in the shared library. */
    public $available_q = '';

    /** @var Course */
    private $course;

    /**
     * {@inheritdoc}
     */
    public function __construct(Course $course, $config = [])
    {
        $this->course = $course;
        parent::__construct($config);
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['q', 'available_q'], 'trim'],
            [['q', 'available_q'], 'string', 'max' => 160],
        ];
    }

    /**
     * Loads and validates unscoped query-string filters.
     */
    public function loadFilters(array $params)
    {
        if (!$this->load($params, '') || !$this->validate()) {
            $this->q = '';
            $this->available_q = '';
        }
    }

    public function getCourseWordProvider()
    {
        $query = $this->course->getWords()->alias('word');
        if ($this->q !== '') {
            $query->andWhere([
                'or',
                ['like', 'word.word', $this->q],
                ['like', 'word.phonetic', $this->q],
                ['like', 'word.definition', $this->q],
            ]);
        }

        return new ActiveDataProvider([
            'query'      => $query->orderBy(['word.word' => SORT_ASC]),
            'pagination' => [
                'pageSize'  => 25,
                'pageParam' => 'word-page',
            ],
        ]);
    }

    /**
     * @return \yii\data\ActiveDataProvider
     */
    public function getAvailableWordProvider()
    {
        $query = Word::find()->alias('word')
                     ->andWhere([
                         'not in',
                         'word.id',
                         (new Query())
                             ->select('word_id')
                             ->from('{{%course_word}}')
                             ->where(['course_id' => $this->course->id]),
                     ]);
        if ($this->available_q !== '') {
            $query->andWhere([
                'or',
                ['like', 'word.word', $this->available_q],
                ['like', 'word.phonetic', $this->available_q],
                ['like', 'word.definition', $this->available_q],
            ]);
        }

        return new ActiveDataProvider([
            'query'      => $query->orderBy(['word.word' => SORT_ASC]),
            'pagination' => [
                'pageSize'  => 10,
                'pageParam' => 'available-page',
            ],
        ]);
    }
}

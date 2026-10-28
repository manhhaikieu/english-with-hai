<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Word;

/**
 * WordSearch represents the model behind the search form of `common\models\Word`.
 */
class WordSearch extends Word
{
    public $query;
    public $quality;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'created_at', 'updated_at'], 'integer'],
            [['word', 'phonetic', 'definition', 'audio', 'example', 'example_translation', 'image', 'query', 'quality'], 'safe'],
            ['quality', 'in', 'range' => ['', 'complete', 'missing_phonetic', 'missing_definition', 'missing_audio']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Word::find()->with('courses');

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => [
                'pageSize'      => 20,
                'pageSizeLimit' => [10, 100],
            ],
            'sort'       => [
                'defaultOrder' => ['word' => SORT_ASC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id'         => $this->id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['like', 'word', $this->word])
              ->andFilterWhere(['like', 'phonetic', $this->phonetic])
              ->andFilterWhere(['like', 'definition', $this->definition])
              ->andFilterWhere(['like', 'audio', $this->audio])
              ->andFilterWhere(['like', 'example', $this->example])
              ->andFilterWhere(['like', 'example_translation', $this->example_translation])
              ->andFilterWhere(['like', 'image', $this->image]);

        $term = trim((string)$this->query);
        if ($term !== '') {
            $query->andWhere([
                'or',
                ctype_digit($term) ? ['id' => (int)$term] : ['id' => -1],
                ['like', 'word', $term],
                ['like', 'phonetic', $term],
                ['like', 'definition', $term],
            ]);
        }

        if ($this->quality === 'complete') {
            $query->andWhere([
                'and',
                ['not', ['phonetic' => [null, '']]],
                ['not', ['definition' => [null, '']]],
                ['not', ['audio' => [null, '']]],
            ]);
        } elseif ($this->quality === 'missing_phonetic') {
            $query->andWhere(['phonetic' => [null, '']]);
        } elseif ($this->quality === 'missing_definition') {
            $query->andWhere(['definition' => [null, '']]);
        } elseif ($this->quality === 'missing_audio') {
            $query->andWhere(['audio' => [null, '']]);
        }

        return $dataProvider;
    }

    /**
     * @return int[]
     */
    public function getSummaryCounts(): array
    {
        $row = Word::find()->select([
            'total'              => new \yii\db\Expression('COUNT(*)'),
            'missing_phonetic'   => new \yii\db\Expression("SUM(CASE WHEN [[phonetic]] IS NULL OR [[phonetic]] = '' THEN 1 ELSE 0 END)"),
            'missing_definition' => new \yii\db\Expression("SUM(CASE WHEN [[definition]] IS NULL OR [[definition]] = '' THEN 1 ELSE 0 END)"),
            'missing_audio'      => new \yii\db\Expression("SUM(CASE WHEN [[audio]] IS NULL OR [[audio]] = '' THEN 1 ELSE 0 END)"),
        ])->asArray()->one();

        return [
            'total'              => (int)($row['total'] ?? 0),
            'missing_phonetic'   => (int)($row['missing_phonetic'] ?? 0),
            'missing_definition' => (int)($row['missing_definition'] ?? 0),
            'missing_audio'      => (int)($row['missing_audio'] ?? 0),
        ];
    }
}

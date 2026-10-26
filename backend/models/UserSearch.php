<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\User;

/**
 * UserSearch represents the model behind the search form of `common\models\User`.
 */
class UserSearch extends User
{
    public $query;
    public $access_state;
    public $role;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'status', 'is_admin'], 'integer'],
            [['username', 'email', 'query', 'access_state', 'role'], 'safe'],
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
        $query = User::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC, 'id' => SORT_DESC]],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'status' => $this->status,
            'is_admin' => $this->is_admin,
        ]);

        if ($this->access_state === 'active') {
            $query->andWhere(['status' => User::STATUS_ACTIVE]);
        } elseif ($this->access_state === 'disabled') {
            $query->andWhere(['<>', 'status', User::STATUS_ACTIVE]);
        }
        if ($this->role === 'admin') {
            $query->andWhere(['is_admin' => 1]);
        } elseif ($this->role === 'learner') {
            $query->andWhere(['is_admin' => 0]);
        }
        if (trim((string)$this->query) !== '') {
            $needle = trim((string)$this->query);
            $conditions = ['or', ['like', 'username', $needle], ['like', 'email', $needle]];
            if (ctype_digit($needle)) {
                $conditions[] = ['id' => (int)$needle];
            }
            $query->andWhere($conditions);
        }

        $query->andFilterWhere(['like', 'username', $this->username])
            ->andFilterWhere(['like', 'email', $this->email]);

        return $dataProvider;
    }
}

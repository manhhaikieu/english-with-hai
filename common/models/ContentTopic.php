<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int         $id
 * @property string      $code
 * @property string      $name_vi
 * @property string      $name_en
 * @property string|null $description
 * @property string|null $keywords
 * @property string|null $ai_prompt
 * @property int         $sort_order
 * @property string      $status
 * @property int         $created_at
 * @property int         $updated_at
 */
class ContentTopic extends ActiveRecord
{
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%content_topic}}';
    }

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [
            [['code', 'name_vi', 'name_en'], 'required'],
            [['code', 'name_vi', 'name_en', 'description', 'keywords', 'ai_prompt'], 'trim'],
            [['description', 'keywords', 'ai_prompt'], 'string', 'max' => 500],
            [['sort_order'], 'integer', 'min' => 0],
            [['code'], 'string', 'max' => 64],
            [
                ['code'],
                'match',
                'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                'message' => Yii::t('app', 'Use lowercase letters, numbers and hyphens only.'),
            ],
            [['code'], 'unique'],
            [['name_vi', 'name_en'], 'string', 'max' => 120],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE]],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['sort_order'], 'default', 'value' => 0],
        ];
    }

    /**
     * @inheritDoc
     */
    public function attributeLabels()
    {
        return [
            'code'        => Yii::t('app', 'Code / slug'),
            'name_vi'     => Yii::t('app', 'Vietnamese name'),
            'name_en'     => Yii::t('app', 'English name'),
            'description' => Yii::t('app', 'Description'),
            'keywords'    => Yii::t('app', 'Keywords / aliases'),
            'ai_prompt'   => Yii::t('app', 'AI prompt guidance'),
            'sort_order'  => Yii::t('app', 'Display order'),
            'status'      => Yii::t('app', 'Status'),
        ];
    }

    /**
     * @return string
     */
    public function getLocalizedName()
    {
        return Yii::$app !== null && Yii::$app->language === 'en-US' ? $this->name_en : $this->name_vi;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActivities()
    {
        return $this->hasMany(SkillActivity::class, ['topic_id' => 'id']);
    }

    /**
     * Values stay compatible with existing learner URLs while labels are localized.
     */
    public static function activeOptions()
    {
        try {
            if (Yii::$app === null || Yii::$app->db->schema->getTableSchema(self::tableName(), true) === null) {
                return SkillActivity::getPracticeTopics();
            }

            $options = [];
            foreach (self::find()->where(['status' => self::STATUS_ACTIVE])->orderBy([
                'sort_order' => SORT_ASC,
                'id'         => SORT_ASC,
            ])->all() as $topic) {
                $options[$topic->name_en] = $topic->getLocalizedName();
            }
            return $options ?: SkillActivity::getPracticeTopics();
        } catch (\Throwable $exception) {
            // Keep forms usable while an environment is waiting for the catalog migration.
            return SkillActivity::getPracticeTopics();
        }
    }

    /**
     * @param $value
     * @return array|\yii\db\ActiveRecord|\yii\db\T|null
     */
    public static function findByIdentifier($value)
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        try {
            return self::find()->where([
                'or',
                ['code' => $value],
                ['name_en' => $value],
                ['name_vi' => $value],
            ])->one();
        } catch (\Throwable $exception) {
            return null;
        }
    }

    /**
     * @param $value
     * @return int|null
     */
    public static function resolveId($value)
    {
        $topic = self::findByIdentifier($value);
        return $topic === null ? null : (int)$topic->id;
    }
}

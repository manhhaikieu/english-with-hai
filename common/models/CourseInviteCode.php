<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int         $id
 * @property int         $course_id
 * @property string      $label
 * @property string      $code_hash
 * @property string|null $code_hint
 * @property int|null    $expires_at
 * @property int|null    $max_uses
 * @property int         $usage_count
 * @property int         $is_active
 * @property int|null    $created_by
 * @property int         $created_at
 * @property int         $updated_at
 */
class CourseInviteCode extends ActiveRecord
{
    public $plain_code;
    public $expires_on;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%course_invite_code}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['course_id', 'label', 'plain_code'], 'required'],
            [['course_id', 'expires_at', 'max_uses', 'usage_count', 'created_by'], 'integer'],
            ['label', 'string', 'max' => 120],
            ['plain_code', 'string', 'min' => 6, 'max' => 100],
            ['max_uses', 'integer', 'min' => 1, 'skipOnEmpty' => true],
            ['expires_on', 'date', 'format' => 'php:Y-m-d', 'skipOnEmpty' => true],
        ];
    }

    /**
     * @param $insert
     * @return bool
     * @throws \yii\base\Exception
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($this->plain_code !== null && trim($this->plain_code) !== '') {
            $code            = trim($this->plain_code);
            $this->code_hash = Yii::$app->security->generatePasswordHash($code);
            $this->code_hint = self::buildHint($code);
        }
        $this->expires_at = $this->expires_on
            ? strtotime($this->expires_on . ' 23:59:59')
            : null;

        return true;
    }

    /**
     * @return bool
     */
    public function isUsable(): bool
    {
        return (bool)$this->is_active
               && ($this->expires_at === null || $this->expires_at >= time())
               && ($this->max_uses === null || $this->usage_count < $this->max_uses);
    }

    /**
     * @param string $code
     * @return bool
     */
    public function matches(string $code): bool
    {
        return $this->isUsable()
               && $code !== ''
               && Yii::$app->security->validatePassword($code, $this->code_hash);
    }

    /**
     * @param int    $courseId
     * @param string $code
     * @return self|null
     */
    public static function findUsableForCourse(int $courseId, string $code): ?self
    {
        $query = self::find()
                     ->where(['course_id' => $courseId, 'is_active' => true])
                     ->andWhere(['or', ['expires_at' => null], ['>=', 'expires_at', time()]])
                     ->andWhere([
                         'or',
                         ['max_uses' => null],
                         ['>', 'max_uses', new \yii\db\Expression('[[usage_count]]')],
                     ]);

        foreach ($query->all() as $inviteCode) {
            if ($inviteCode->matches($code)) {
                return $inviteCode;
            }
        }

        return null;
    }

    /**
     * @param string $code
     * @return string
     */
    private static function buildHint(string $code): string
    {
        $length = mb_strlen($code, 'UTF-8');
        if ($length <= 4) {
            return str_repeat('•', $length);
        }

        return mb_substr($code, 0, 2, 'UTF-8')
               . str_repeat('•', min(8, $length - 4))
               . mb_substr($code, -2, null, 'UTF-8');
    }
}

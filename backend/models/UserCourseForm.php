<?php

namespace backend\models;

use common\models\CourseInviteCode;
use common\models\UserCourse;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\base\Model;

/**
 * Handles the administrator enrollment editor without exposing persistence
 * details or hashed invitation codes to the view/controller.
 */
class UserCourseForm extends Model
{
    public const METHOD_FREE = 'free';
    public const METHOD_CODE = 'code';

    public $user_id;
    public $course_id;
    public $enrollment_method;
    public $enrollment_code;
    public $enrolled_at;

    /** @var UserCourse */
    private $enrollment;

    /** @var int */
    private $originalCourseId;

    /** @var int|null */
    private $originalInviteCodeId;

    /**
     * @param \common\models\UserCourse $enrollment
     * @param                           $config
     * @throws \yii\base\InvalidConfigException
     */
    public function __construct(UserCourse $enrollment, $config = [])
    {
        $this->enrollment           = $enrollment;
        $this->originalCourseId     = (int)$enrollment->course_id;
        $this->originalInviteCodeId = $enrollment->invite_code_id === null
            ? null
            : (int)$enrollment->invite_code_id;
        $this->user_id              = (int)$enrollment->user_id;
        $this->course_id            = (int)$enrollment->course_id;
        $this->enrollment_method    = $this->originalInviteCodeId === null
            ? self::METHOD_FREE
            : self::METHOD_CODE;
        $this->enrolled_at          = $enrollment->created_at
            ? Yii::$app->formatter->asDatetime($enrollment->created_at, 'php:Y-m-d\TH:i')
            : date('Y-m-d\TH:i');

        parent::__construct($config);
    }

    /**
     * @inheritDoc
     */
    public function rules(): array
    {
        return [
            [['user_id', 'course_id', 'enrollment_method', 'enrolled_at'], 'required'],
            [['user_id', 'course_id'], 'integer'],
            ['user_id', 'exist', 'targetClass' => \common\models\User::class, 'targetAttribute' => 'id'],
            ['user_id', 'validateLearnerAccount'],
            ['course_id', 'exist', 'targetClass' => \common\models\Course::class, 'targetAttribute' => 'id'],
            ['enrollment_method', 'in', 'range' => [self::METHOD_FREE, self::METHOD_CODE]],
            ['enrollment_code', 'trim'],
            ['enrollment_code', 'string', 'min' => 6, 'max' => 100, 'skipOnEmpty' => true],
            ['enrolled_at', 'date', 'format' => 'php:Y-m-d\TH:i'],
            [['user_id', 'course_id'], 'validateUniqueEnrollment'],
            ['enrollment_code', 'validateEnrollmentCode'],
        ];
    }

    /**
     * @inheritDoc
     */
    public function attributeLabels(): array
    {
        return [
            'user_id'           => Yii::t('app', 'Learner'),
            'course_id'         => Yii::t('app', 'Course'),
            'enrollment_method' => Yii::t('app', 'Enrollment method'),
            'enrollment_code'   => Yii::t('app', 'Enrollment code'),
            'enrolled_at'       => Yii::t('app', 'Enrolled at'),
        ];
    }

    /**
     * @return void
     */
    public function validateUniqueEnrollment(): void
    {
        if ($this->hasErrors('user_id') || $this->hasErrors('course_id')) {
            return;
        }

        $exists = UserCourse::find()
                            ->where(['user_id' => (int)$this->user_id, 'course_id' => (int)$this->course_id])
                            ->andWhere(['<>', 'id', (int)$this->enrollment->id])
                            ->exists();

        if ($exists) {
            $this->addError('course_id', Yii::t('app', 'This learner is already enrolled in the selected course.'));
        }
    }

    /**
     * @return void
     */
    public function validateLearnerAccount(): void
    {
        if ($this->hasErrors('user_id')) {
            return;
        }

        $isLearner = \common\models\User::find()
                                        ->where([
                                            'id'       => (int)$this->user_id,
                                            'status'   => [
                                                \common\models\User::STATUS_ACTIVE,
                                                \common\models\User::STATUS_INACTIVE,
                                            ],
                                            'is_admin' => false,
                                        ])
                                        ->exists();

        if (!$isLearner) {
            $this->addError('user_id', Yii::t('app', 'Administrator accounts cannot be enrolled as learners.'));
        }
    }

    /**
     * @return void
     */
    public function validateEnrollmentCode(): void
    {
        if ($this->enrollment_method !== self::METHOD_CODE || $this->hasErrors('course_id')) {
            return;
        }

        $canKeepExistingCode = $this->originalInviteCodeId !== null
                               && (int)$this->course_id === $this->originalCourseId
                               && trim((string)$this->enrollment_code) === '';
        if ($canKeepExistingCode) {
            return;
        }

        if (trim((string)$this->enrollment_code) === '') {
            $this->addError('enrollment_code', Yii::t('app', 'Enter a valid enrollment code for the selected course.'));
            return;
        }

        if (CourseInviteCode::findUsableForCourse((int)$this->course_id, (string)$this->enrollment_code) === null) {
            $this->addError('enrollment_code',
                Yii::t('app', 'The enrollment code is invalid, expired, or has reached its usage limit.'));
        }
    }

    /**
     * @return bool
     * @throws \DateInvalidTimeZoneException
     */
    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $inviteCode = null;
        if ($this->enrollment_method === self::METHOD_CODE) {
            $plainCode = trim((string)$this->enrollment_code);
            if ($plainCode !== '') {
                $inviteCode = CourseInviteCode::findUsableForCourse((int)$this->course_id, $plainCode);
            } elseif ($this->originalInviteCodeId !== null && (int)$this->course_id === $this->originalCourseId) {
                $inviteCode = CourseInviteCode::findOne($this->originalInviteCodeId);
            }
            if ($inviteCode === null) {
                $this->addError('enrollment_code',
                    Yii::t('app', 'Enter a valid enrollment code for the selected course.'));
                return false;
            }
        }

        $timezone = new DateTimeZone(Yii::$app->timeZone ?: 'Asia/Ho_Chi_Minh');
        $date     = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string)$this->enrolled_at, $timezone);
        if ($date === false) {
            $this->addError('enrolled_at', Yii::t('app', 'The enrollment date is invalid.'));
            return false;
        }

        $transaction = UserCourse::getDb()->beginTransaction();
        try {
            $oldInviteCodeId = $this->enrollment->invite_code_id === null ? null : (int)$this->enrollment->invite_code_id;
            $newInviteCodeId = $inviteCode ? (int)$inviteCode->id : null;

            $this->enrollment->user_id        = (int)$this->user_id;
            $this->enrollment->course_id      = (int)$this->course_id;
            $this->enrollment->invite_code_id = $newInviteCodeId;
            $this->enrollment->created_at     = $date->getTimestamp();

            if (!$this->enrollment->save()) {
                foreach ($this->enrollment->getErrors() as $attribute => $errors) {
                    $target = $attribute === 'invite_code_id' ? 'enrollment_code' : $attribute;
                    $this->addErrors([$target => $errors]);
                }
                $transaction->rollBack();
                return false;
            }

            if ($oldInviteCodeId !== $newInviteCodeId) {
                if ($oldInviteCodeId !== null) {
                    CourseInviteCode::updateAllCounters(['usage_count' => -1], [
                        'and',
                        ['id' => $oldInviteCodeId],
                        ['>', 'usage_count', 0],
                    ]);
                }
                if ($newInviteCodeId !== null) {
                    $updated = CourseInviteCode::updateAllCounters(['usage_count' => 1], [
                        'and',
                        ['id' => $newInviteCodeId, 'is_active' => true],
                        ['or', ['expires_at' => null], ['>=', 'expires_at', time()]],
                        ['or', ['max_uses' => null], ['>', 'max_uses', new \yii\db\Expression('[[usage_count]]')]],
                    ]);
                    if ($updated !== 1) {
                        $transaction->rollBack();
                        $this->addError('enrollment_code',
                            Yii::t('app', 'The enrollment code is invalid, expired, or has reached its usage limit.'));
                        return false;
                    }
                }
            }

            $transaction->commit();
            return true;
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            Yii::error($exception, __METHOD__);
            $this->addError('course_id', Yii::t('app', 'Unable to save the enrollment. Please try again.'));
            return false;
        }
    }

    /**
     * @return \common\models\UserCourse
     */
    public function getEnrollment(): UserCourse
    {
        return $this->enrollment;
    }
}

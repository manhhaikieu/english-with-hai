<?php

namespace frontend\models;

use common\models\User;
use Yii;
use yii\base\Model;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

class ProfileForm extends Model
{
    public $username;
    public $email;
    public $phone;
    public $password;
    /** @var UploadedFile|null */
    public $avatar;

    /** @var User */
    private $user;

    /**
     * @param \common\models\User $user
     * @param                     $config
     */
    public function __construct(User $user, $config = [])
    {
        $this->user = $user;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->phone = $user->phone;
        parent::__construct($config);
    }

    /**
     * @return array|\mixed[][]|\yii\validators\Validator[]
     */
    public function rules()
    {
        $currentUserId = $this->user->id;

        return [
            [['username', 'email'], 'trim'],
            [['username', 'email'], 'required'],
            ['username', 'string', 'min' => 2, 'max' => 255],
            ['username', 'unique', 'targetClass' => User::class, 'filter' => static function ($query) use ($currentUserId) {
                $query->andWhere(['<>', 'id', $currentUserId]);
            }],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['email', 'unique', 'targetClass' => User::class, 'filter' => static function ($query) use ($currentUserId) {
                $query->andWhere(['<>', 'id', $currentUserId]);
            }],
            ['phone', 'trim'],
            ['phone', 'string', 'max' => 20],
            ['password', 'string', 'min' => Yii::$app->params['user.passwordMinLength'], 'skipOnEmpty' => true],
            ['avatar', 'file',
                'skipOnEmpty' => true,
                'extensions' => ['png', 'jpg', 'jpeg', 'webp'],
                'mimeTypes' => ['image/png', 'image/jpeg', 'image/webp'],
                'checkExtensionByMimeType' => true,
                'maxSize' => 2 * 1024 * 1024,
                'maxFiles' => 1,
            ],
        ];
    }

    /**
     * @return bool
     * @throws \yii\base\Exception
     * @throws \yii\db\Exception
     */
    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $newAvatarPath = null;
        if ($this->avatar instanceof UploadedFile) {
            $uploadDir = Yii::getAlias('@frontend/web/uploads/avatars');
            FileHelper::createDirectory($uploadDir, 0755, true);
            $fileName = Yii::$app->security->generateRandomString(32)
                . '.' . strtolower($this->avatar->extension);
            $absolutePath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

            if (!$this->avatar->saveAs($absolutePath, false)) {
                $this->addError('avatar', Yii::t('app', 'Unable to save the avatar.'));
                return false;
            }

            $newAvatarPath = '/uploads/avatars/' . $fileName;
        }

        $this->user->username = $this->username;
        $this->user->email = $this->email;
        $this->user->phone = $this->phone ?: null;
        if ($this->password !== null && $this->password !== '') {
            $this->user->setPassword($this->password);
            $this->user->generateAuthKey();
        }
        if ($newAvatarPath !== null) {
            $this->user->avatar = $newAvatarPath;
        }

        if ($this->user->save()) {
            return true;
        }

        if ($newAvatarPath !== null) {
            @unlink(Yii::getAlias('@frontend/web') . $newAvatarPath);
        }
        $this->addErrors($this->user->getErrors());
        return false;
    }
}

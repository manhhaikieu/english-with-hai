<?php

namespace backend\models;

use Yii;
use yii\base\Model;

class BrandLogoUploadForm extends Model
{
    /** @var \yii\web\UploadedFile|null */
    public $logo;

    public function rules()
    {
        return [
            ['logo', 'required'],
            ['logo', 'image',
                'extensions' => ['png', 'jpg', 'jpeg', 'webp'],
                'mimeTypes' => ['image/png', 'image/jpeg', 'image/webp'],
                'minWidth' => 64,
                'minHeight' => 64,
                'maxWidth' => 2048,
                'maxHeight' => 2048,
                'maxSize' => 2 * 1024 * 1024,
                'checkExtensionByMimeType' => true,
            ],
        ];
    }

    public function attributeLabels()
    {
        return ['logo' => Yii::t('app', 'Brand logo')];
    }
}

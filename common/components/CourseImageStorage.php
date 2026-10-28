<?php

namespace common\components;

use Yii;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * Stores course images outside the public web roots so deployments can mount
 * the directory as persistent storage and serve files through an application route.
 */
class CourseImageStorage
{
    public const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * @return array{key:string,path:string}|null
     */
    public function store(UploadedFile $file)
    {
        $directory = $this->getStorageDirectory();
        FileHelper::createDirectory($directory, 0775, true);

        $extension = strtolower((string)$file->extension);
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return null;
        }

        $key  = Yii::$app->security->generateRandomString(32) . '.' . $extension;
        $path = $directory . DIRECTORY_SEPARATOR . $key;
        if (!$file->saveAs($path)) {
            return null;
        }

        return ['key' => $key, 'path' => $path];
    }

    public function resolve($key)
    {
        $key = $this->normalizeKey($key);
        if ($key === null) {
            return null;
        }

        $path = $this->getStorageDirectory() . DIRECTORY_SEPARATOR . $key;
        return is_file($path) ? $path : null;
    }

    /**
     * @param $key
     * @return string|null
     */
    public function normalizeKey($key)
    {
        $key = trim((string)$key);
        if ($key === '' || basename($key) !== $key) {
            return null;
        }

        return preg_match('/^[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)$/i', $key) ? $key : null;
    }

    /**
     * @return false|string
     */
    public function getStorageDirectory()
    {
        $config = Yii::$app->params['courseImages'] ?? [];
        $path   = $config['storagePath'] ?? '@storage/course-images';
        return Yii::getAlias($path);
    }
}

<?php

namespace common\components;

use Yii;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

class BrandLogoStorage
{
    private const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * @return array{path:string,key:string,version:int}|null
     */
    public function store(UploadedFile $file)
    {
        $extension = strtolower((string)$file->extension);
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return null;
        }

        $directory = $this->getStorageDirectory();
        FileHelper::createDirectory($directory, 0775, true);
        $temporaryPath = $directory . DIRECTORY_SEPARATOR . '.logo-' . Yii::$app->security->generateRandomString(16);
        if (!$file->saveAs($temporaryPath)) {
            return null;
        }

        $hash = substr(hash_file('sha256', $temporaryPath), 0, 20);
        $key  = 'logo-' . $hash . '.' . $extension;
        $path = $directory . DIRECTORY_SEPARATOR . $key;
        if (!@rename($temporaryPath, $path)) {
            @unlink($temporaryPath);
            return null;
        }

        foreach ($this->findLogoPaths() as $oldPath) {
            if ($oldPath !== $path) {
                @unlink($oldPath);
            }
        }

        clearstatcache(true, $path);
        return ['path' => $path, 'key' => $key, 'version' => (int)filemtime($path)];
    }

    /**
     * @return array{path:string,key:string,version:int}|null
     */
    public function current()
    {
        $paths = $this->findLogoPaths();
        if (!$paths) {
            return null;
        }
        usort($paths, static function ($left, $right) {
            return (int)filemtime($right) <=> (int)filemtime($left);
        });
        $path = $paths[0];
        return ['path' => $path, 'key' => basename($path), 'version' => (int)filemtime($path)];
    }

    /**
     * @return false|string
     */
    public function getStorageDirectory()
    {
        $config = Yii::$app->params['brandLogo'] ?? [];
        return Yii::getAlias($config['storagePath'] ?? '@storage/branding');
    }

    /**
     * @return array
     */
    private function findLogoPaths()
    {
        $directory = $this->getStorageDirectory();
        if (!is_dir($directory)) {
            return [];
        }

        $paths = [];
        foreach (self::ALLOWED_EXTENSIONS as $extension) {
            $matches = glob($directory . DIRECTORY_SEPARATOR . 'logo-*.' . $extension) ?: [];
            $paths   = array_merge($paths, $matches);
        }

        return array_values(array_filter($paths, 'is_file'));
    }
}

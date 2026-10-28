<?php

use common\components\CourseImageStorage;
use common\models\Course;
use yii\db\Migration;
use yii\db\Query;
use yii\helpers\FileHelper;

/**
 * Copies legacy backend uploads into persistent course media storage.
 *
 * Source files are intentionally retained so this migration is recoverable.
 */
class m261028_000001_migrate_course_images_to_managed_storage extends Migration
{
    public function safeUp()
    {
        $storage   = new CourseImageStorage();
        $targetDir = $storage->getStorageDirectory();
        FileHelper::createDirectory($targetDir, 0775, true);

        $courses = (new Query())
            ->select(['id', 'image'])
            ->from('{{%course}}')
            ->where(['not', ['image' => null]])
            ->andWhere(['<>', 'image', ''])
            ->all($this->db);

        $migrated = 0;
        foreach ($courses as $course) {
            $path = parse_url((string)$course['image'], PHP_URL_PATH);
            if (!is_string($path)
                || !preg_match('#/uploads/courses/([^/]+)$#', $path, $matches)) {
                continue;
            }

            $key = $storage->normalizeKey(rawurldecode($matches[1]));
            if ($key === null) {
                continue;
            }

            $source = Yii::getAlias('@backend/web/uploads/courses') . DIRECTORY_SEPARATOR . $key;
            $target = $targetDir . DIRECTORY_SEPARATOR . $key;
            if (!is_file($source)) {
                echo "Course {$course['id']}: legacy image is missing at {$source}.\n";
                continue;
            }

            if (!is_file($target) && !copy($source, $target)) {
                throw new RuntimeException("Unable to copy course image {$key} into persistent storage.");
            }

            $this->update('{{%course}}', [
                'image' => Course::IMAGE_STORAGE_PREFIX . $key,
            ], ['id' => $course['id']]);
            $migrated++;
        }

        echo "Migrated {$migrated} course image(s). Legacy files were preserved.\n";
    }

    public function safeDown()
    {
        echo "This migration cannot safely reconstruct environment-specific legacy URLs.\n";
        return false;
    }
}

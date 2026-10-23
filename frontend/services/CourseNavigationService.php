<?php

namespace frontend\services;

use common\models\Course;
use Yii;

/**
 * Builds the course navigation data used by the shared frontend layout.
 */
class CourseNavigationService
{
    /**
     * @return array
     */
    public function getMenuItems()
    {
        $availableCategories = [];
        foreach (Course::find()->orderBy(['id' => SORT_ASC])->all() as $course) {
            $availableCategories[$course->getCategory()] = true;
        }

        $items = [
            [
                'icon'  => '📚',
                'label' => Yii::t('app', 'All courses'),
                'route' => ['/course/index'],
                'class' => '',
            ],
            [
                'icon'  => '✍️',
                'label' => Yii::t('app', 'Writing'),
                'route' => ['/writing/index'],
                'class' => 'course-nav-item--writing',
            ],
        ];

        foreach ($this->getCategoryConfig() as $category => $icon) {
            if (!isset($availableCategories[$category])) {
                continue;
            }

            $items[] = [
                'icon'  => $icon,
                'label' => Yii::t('app', $category),
                'route' => ['/course/index', 'category' => $category],
                'class' => '',
            ];
        }

        return $items;
    }

    /**
     * @return array
     */
    private function getCategoryConfig()
    {
        return [
            Course::CATEGORY_BASIC_ENGLISH       => '📘',
            Course::CATEGORY_BASIC_CHINESE       => '🏮',
            Course::CATEGORY_COMMUNICATION       => '💼',
            Course::CATEGORY_SPECIALIZED_ENGLISH => '💻',
            Course::CATEGORY_EXAM_PREPARATION    => '🎓',
        ];
    }
}

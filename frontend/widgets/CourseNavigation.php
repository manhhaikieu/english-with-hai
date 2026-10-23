<?php

namespace frontend\widgets;

use frontend\services\CourseNavigationService;
use yii\base\Widget;

/**
 * Renders the reusable desktop course navigation menu.
 */
class CourseNavigation extends Widget
{
    /** @var string */
    public $currentRoute = '';

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        return $this->render('course-navigation', [
            'active' => $this->isActive(),
            'items'  => (new CourseNavigationService())->getMenuItems(),
        ]);
    }

    /**
     * @return bool
     */
    private function isActive()
    {
        return $this->currentRoute === 'course/index'
            || strpos($this->currentRoute, 'writing/') === 0;
    }
}

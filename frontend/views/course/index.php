<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */
/** @var string|null $activeCategory */
/** @var int[] $enrolledCourseIds */

use common\models\Course;
use yii\db\Query;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Courses') . ' - EnglishWithHai';

$categoryConfig = [
    Course::CATEGORY_BASIC_ENGLISH => ['icon' => 'menu_book', 'tone' => 'yellow'],
    Course::CATEGORY_BASIC_CHINESE => ['icon' => 'translate', 'tone' => 'peach'],
    Course::CATEGORY_COMMUNICATION => ['icon' => 'forum', 'tone' => 'yellow'],
    Course::CATEGORY_SPECIALIZED_ENGLISH => ['icon' => 'code', 'tone' => 'neutral'],
    Course::CATEGORY_EXAM_PREPARATION => ['icon' => 'school', 'tone' => 'blue'],
];

$userId = Yii::$app->user->isGuest ? null : (int)Yii::$app->user->id;
$enrolledCourseIds = array_map('intval', $enrolledCourseIds ?? []);
$courseCards = [];

foreach ($courses as $course) {
    $courseId = (int)$course->id;
    $category = $course->getCategory();
    $totalWords = (int)$course->getWords()->count();
    $writingExerciseCount = (int)$course->getWords()
        ->andWhere(['not', ['example' => null]])
        ->andWhere(['<>', 'example', ''])
        ->andWhere(['not', ['example_translation' => null]])
        ->andWhere(['<>', 'example_translation', ''])
        ->count();
    $memorizedCount = 0;
    $learningCount = 0;
    $dueCount = 0;

    if ($userId !== null) {
        $progressQuery = (new Query())
            ->from('{{%user_word_progress}}')
            ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
            ->where([
                '{{%course_word}}.course_id' => $courseId,
                '{{%user_word_progress}}.user_id' => $userId,
                '{{%user_word_progress}}.course_id' => $courseId,
            ]);

        $memorizedCount = (int)(clone $progressQuery)
            ->andWhere(['{{%user_word_progress}}.level' => 5])
            ->count();
        $learningCount = (int)(clone $progressQuery)
            ->andWhere(['between', '{{%user_word_progress}}.level', 1, 4])
            ->count();
        $dueCount = (int)(clone $progressQuery)
            ->andWhere(['<=', '{{%user_word_progress}}.next_review_at', time()])
            ->count();
    }

    $notLearnedCount = max(0, $totalWords - $memorizedCount - $learningCount);
    $learnedPercent = $totalWords > 0 ? (($memorizedCount + $learningCount) / $totalWords) * 100 : 0;
    $memorizedPercent = $totalWords > 0 ? ($memorizedCount / $totalWords) * 100 : 0;

    if ($category === Course::CATEGORY_BASIC_CHINESE) {
        $heroTitle = '汉语';
    } elseif ($category === Course::CATEGORY_EXAM_PREPARATION) {
        $heroTitle = 'IELTS';
    } elseif (preg_match('/\b(\d{3,4})\b/u', $course->localizedTitle, $matches)) {
        $heroTitle = $matches[1];
    } else {
        $heroTitle = mb_strtoupper(mb_substr($course->localizedTitle, 0, 8, 'UTF-8'), 'UTF-8');
    }

    $courseCards[] = [
        'course' => $course,
        'category' => $category,
        'config' => $categoryConfig[$category] ?? ['icon' => 'menu_book', 'tone' => 'neutral'],
        'isEnrolled' => in_array($courseId, $enrolledCourseIds, true),
        'totalWords' => $totalWords,
        'writingExerciseCount' => $writingExerciseCount,
        'memorizedCount' => $memorizedCount,
        'learningCount' => $learningCount,
        'notLearnedCount' => $notLearnedCount,
        'dueCount' => $dueCount,
        'learnedPercent' => $learnedPercent,
        'memorizedPercent' => $memorizedPercent,
        'heroTitle' => $heroTitle,
    ];
}

$myCourses = array_values(array_filter($courseCards, static function ($card) {
    return $card['isEnrolled'];
}));
$exploreCourses = array_values(array_filter($courseCards, static function ($card) {
    return !$card['isEnrolled'];
}));

$filterCategories = [
    ['category' => null, 'label' => Yii::t('app', 'All')],
    ['category' => Course::CATEGORY_COMMUNICATION, 'label' => Yii::t('app', Course::CATEGORY_COMMUNICATION)],
    ['category' => Course::CATEGORY_SPECIALIZED_ENGLISH, 'label' => Yii::t('app', 'Specialized')],
];
?>

<main class="course-catalog-page">
    <div class="course-catalog-shell">
        <header class="course-catalog-hero">
            <div>
                <p class="course-catalog-eyebrow"><?= Html::encode(Yii::t('app', 'Courses')) ?></p>
                <h1><?= Html::encode(Yii::t('app', 'Choose your vocabulary goal')) ?></h1>
                <p class="course-catalog-intro">
                    <?= Html::encode(Yii::t('app', 'Enroll to activate smart Golden Time (SRS) reminders for long-term retention.')) ?>
                </p>
            </div>

            <nav class="course-catalog-tabs" aria-label="<?= Html::encode(Yii::t('app', 'Course sections')) ?>">
                <a href="#my-courses" class="is-active">
                    <?= Html::encode(Yii::t('app', 'My courses')) ?>
                    <strong><?= count($myCourses) ?></strong>
                </a>
                <a href="#explore-courses">
                    <?= Html::encode(Yii::t('app', 'Explore')) ?>
                    <strong><?= count($exploreCourses) ?></strong>
                </a>
            </nav>
        </header>

        <section class="course-catalog-section" id="my-courses">
            <div class="course-catalog-section-heading">
                <h2><?= Html::encode(Yii::t('app', 'My courses')) ?></h2>
            </div>

            <?php if (!$myCourses): ?>
                <div class="course-catalog-empty">
                    <span class="material-symbols-outlined notranslate" translate="no">school</span>
                    <div>
                        <h3><?= Html::encode(Yii::t('app', 'You have not enrolled in any courses yet')) ?></h3>
                        <p><?= Html::encode(Yii::t('app', 'Explore the courses below and choose your first vocabulary goal.')) ?></p>
                    </div>
                    <a href="#explore-courses" class="course-outline-button"><?= Html::encode(Yii::t('app', 'Explore courses')) ?></a>
                </div>
            <?php else: ?>
                <div class="course-owned-grid">
                    <?php foreach ($myCourses as $card): ?>
                        <?php $course = $card['course']; ?>
                        <?php $hasImage = trim((string)$course->image) !== ''; ?>
                        <article class="course-owned-card is-tone-<?= Html::encode($card['config']['tone']) ?><?= $hasImage ? ' has-image' : '' ?>">
                            <div class="course-owned-visual">
                                <?php if ($hasImage): ?>
                                    <img
                                        src="<?= Html::encode($course->image) ?>"
                                        alt="<?= Html::encode($course->localizedTitle) ?>"
                                        loading="lazy"
                                        onerror="this.closest('.course-owned-card').classList.remove('has-image'); this.remove();"
                                    >
                                <?php endif; ?>
                                <strong><?= Html::encode($card['heroTitle']) ?></strong>
                                <span><?= Html::encode(Yii::t('app', '{count} vocabulary words', ['count' => $card['totalWords']])) ?></span>
                            </div>

                            <div class="course-owned-content">
                                <div class="course-card-meta">
                                    <span><?= Html::encode(Yii::t('app', $card['category'])) ?></span>
                                    <strong><?= Html::encode(Yii::t('app', '{count} due', ['count' => $card['dueCount']])) ?></strong>
                                </div>
                                <h3><?= Html::encode($course->localizedTitle) ?></h3>
                                <p><?= Html::encode($course->localizedDescription) ?></p>

                                <div class="course-owned-stats">
                                    <span><strong><?= $card['memorizedCount'] ?></strong><?= Html::encode(Yii::t('app', 'Memorized')) ?></span>
                                    <span><strong><?= $card['learningCount'] ?></strong><?= Html::encode(Yii::t('app', 'Learning')) ?></span>
                                    <span><strong><?= $card['notLearnedCount'] ?></strong><?= Html::encode(Yii::t('app', 'Not started')) ?></span>
                                </div>

                                <div class="course-owned-progress" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary progress')) ?>">
                                    <i class="is-learning" style="width: <?= min(100, $card['learnedPercent']) ?>%"></i>
                                    <i class="is-mastered" style="width: <?= min(100, $card['memorizedPercent']) ?>%"></i>
                                </div>

                                <div class="course-owned-actions">
                                    <a href="<?= Url::to(['/lesson/index', 'course_id' => (int)$course->id]) ?>" class="course-primary-button">
                                        <span class="material-symbols-outlined notranslate" translate="no">menu_book</span>
                                        <?= Html::encode(Yii::t('app', 'Vocabulary')) ?>
                                    </a>
                                    <?php if ($card['writingExerciseCount'] > 0): ?>
                                        <a href="<?= Url::to(['/writing/index', 'course_id' => (int)$course->id]) ?>" class="course-outline-button">
                                            <span class="material-symbols-outlined notranslate" translate="no">edit</span>
                                            <?= Html::encode(Yii::t('app', 'Writing')) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="course-outline-button is-disabled" title="<?= Html::encode(Yii::t('app', 'No writing exercises yet')) ?>">
                                            <span class="material-symbols-outlined notranslate" translate="no">edit_off</span>
                                            <?= Html::encode(Yii::t('app', 'Writing')) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($card['writingExerciseCount'] === 0): ?>
                                    <small><?= Html::encode(Yii::t('app', 'Writing practice is not available for this course yet.')) ?></small>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($activeCategory !== 'Enrolled Courses'): ?>
            <section class="course-catalog-section course-explore-section" id="explore-courses">
                <div class="course-catalog-section-heading course-explore-heading">
                    <h2><?= Html::encode(Yii::t('app', 'Explore other courses')) ?></h2>
                    <nav class="course-filter-list" aria-label="<?= Html::encode(Yii::t('app', 'Course categories')) ?>">
                        <?php foreach ($filterCategories as $filter): ?>
                            <?php $category = $filter['category']; ?>
                            <?php $isActive = ($category === null && $activeCategory === null) || $activeCategory === $category; ?>
                            <a href="<?= Url::to($category === null ? ['/course/index'] : ['/course/index', 'category' => $category]) ?>" class="<?= $isActive ? 'is-active' : '' ?>"><?= Html::encode($filter['label']) ?></a>
                        <?php endforeach; ?>
                    </nav>
                </div>

                <?php if (!$exploreCourses): ?>
                    <div class="course-catalog-empty">
                        <span class="material-symbols-outlined notranslate" translate="no">done_all</span>
                        <div>
                            <h3><?= Html::encode(Yii::t('app', 'No courses to explore in this category')) ?></h3>
                            <p><?= Html::encode(Yii::t('app', 'Choose another category or continue learning your enrolled courses.')) ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="course-explore-grid">
                        <?php foreach ($exploreCourses as $card): ?>
                            <?php $course = $card['course']; ?>
                            <?php $hasImage = trim((string)$course->image) !== ''; ?>
                            <article class="course-explore-card is-tone-<?= Html::encode($card['config']['tone']) ?><?= $hasImage ? ' has-image' : '' ?>">
                                <div class="course-explore-cover">
                                    <?php if ($hasImage): ?>
                                        <img
                                            src="<?= Html::encode($course->image) ?>"
                                            alt="<?= Html::encode($course->localizedTitle) ?>"
                                            loading="lazy"
                                            onerror="this.closest('.course-explore-card').classList.remove('has-image'); this.remove();"
                                        >
                                    <?php endif; ?>
                                </div>
                                <div class="course-explore-content">
                                    <div class="course-explore-tags">
                                        <span><?= Html::encode(Yii::t('app', $card['category'])) ?></span>
                                        <?php if ($course->requiresEnrollmentCode()): ?>
                                            <strong>
                                                <span class="material-symbols-outlined notranslate" translate="no">lock</span>
                                                <?= Html::encode(Yii::t('app', 'Enrollment code required')) ?>
                                            </strong>
                                        <?php endif; ?>
                                    </div>
                                    <h3><?= Html::encode($course->localizedTitle) ?></h3>
                                    <p><?= Html::encode($course->localizedDescription) ?></p>

                                    <?php if (Yii::$app->user->isGuest): ?>
                                        <div class="course-explore-footer">
                                            <span><?= Html::encode(Yii::t('app', '{count} vocabulary words', ['count' => $card['totalWords']])) ?></span>
                                            <a href="<?= Url::to(['/site/login']) ?>" class="course-outline-button"><?= Html::encode(Yii::t('app', 'Sign in to enroll')) ?></a>
                                        </div>
                                    <?php else: ?>
                                        <?= Html::beginForm(['/course/enroll', 'id' => (int)$course->id], 'post', ['class' => 'course-enroll-form']) ?>
                                            <?php if ($course->requiresEnrollmentCode()): ?>
                                                <label for="course-code-<?= (int)$course->id ?>"><?= Html::encode(Yii::t('app', 'Enrollment code')) ?></label>
                                                <?= Html::passwordInput('enrollment_code', '', [
                                                    'id' => 'course-code-' . (int)$course->id,
                                                    'placeholder' => Yii::t('app', 'Enter enrollment code'),
                                                    'required' => true,
                                                    'autocomplete' => 'off',
                                                    'aria-label' => Yii::t('app', 'Course enrollment code'),
                                                ]) ?>
                                            <?php endif; ?>
                                            <div class="course-explore-footer">
                                                <span><?= Html::encode(Yii::t('app', '{count} vocabulary words', ['count' => $card['totalWords']])) ?></span>
                                                <button type="submit" class="course-primary-button"><?= Html::encode(Yii::t('app', $course->requiresEnrollmentCode() ? 'Confirm code' : 'Enroll')) ?></button>
                                            </div>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

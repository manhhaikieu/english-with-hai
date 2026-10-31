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
$promptCourseId = Yii::$app->user->isGuest ? 0 : (int)Yii::$app->session->getFlash('courseEnrollmentPrompt', 0);
$enrollmentError = Yii::$app->user->isGuest ? '' : (string)Yii::$app->session->getFlash('courseEnrollmentError', '');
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
                        <?php $imageUrl = $course->getImageUrl(); $hasImage = $imageUrl !== ''; ?>
                        <article class="course-owned-card is-tone-<?= Html::encode($card['config']['tone']) ?><?= $hasImage ? ' has-image' : '' ?>">
                            <div class="course-owned-visual">
                                <?php if ($hasImage): ?>
                                    <img
                                        src="<?= Html::encode($imageUrl) ?>"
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
                            <?php $imageUrl = $course->getImageUrl(); $hasImage = $imageUrl !== ''; ?>
                            <article class="course-explore-card is-tone-<?= Html::encode($card['config']['tone']) ?><?= $hasImage ? ' has-image' : '' ?>">
                                <div class="course-explore-cover">
                                    <?php if ($hasImage): ?>
                                        <img
                                            src="<?= Html::encode($imageUrl) ?>"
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
                                        <div class="course-explore-footer">
                                            <span><?= Html::encode(Yii::t('app', '{count} vocabulary words', ['count' => $card['totalWords']])) ?></span>
                                            <?php if ($course->requiresEnrollmentCode()): ?>
                                                <button type="button" class="course-primary-button"
                                                        data-course-enrollment-open
                                                        data-course-id="<?= (int)$course->id ?>"
                                                        data-course-title="<?= Html::encode($course->localizedTitle) ?>"
                                                        data-course-action="<?= Html::encode(Url::to(['/course/enroll', 'id' => (int)$course->id])) ?>">
                                                    <?= Html::encode(Yii::t('app', 'Enroll')) ?>
                                                </button>
                                            <?php else: ?>
                                                <?= Html::beginForm(['/course/enroll', 'id' => (int)$course->id], 'post', ['class' => 'course-enroll-form is-free']) ?>
                                                    <button type="submit" class="course-primary-button"><?= Html::encode(Yii::t('app', 'Enroll')) ?></button>
                                                <?= Html::endForm() ?>
                                            <?php endif; ?>
                                        </div>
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

<?php if (!Yii::$app->user->isGuest): ?>
    <div class="course-enrollment-modal" data-course-enrollment-modal hidden>
        <button type="button" class="course-enrollment-backdrop" data-course-enrollment-close aria-label="<?= Html::encode(Yii::t('app', 'Close')) ?>"></button>
        <section role="dialog" aria-modal="true" aria-labelledby="course-enrollment-title">
            <button type="button" class="course-enrollment-close" data-course-enrollment-close aria-label="<?= Html::encode(Yii::t('app', 'Close')) ?>">×</button>
            <span class="material-symbols-outlined notranslate" translate="no">lock</span>
            <p><?= Html::encode(Yii::t('app', 'This course requires an enrollment code')) ?></p>
            <h2 id="course-enrollment-title" data-course-enrollment-title></h2>
            <small><?= Html::encode(Yii::t('app', 'Enter an active enrollment code supplied by an administrator.')) ?></small>
            <?= Html::beginForm(['/course/enroll'], 'post', ['data-course-enrollment-form' => true]) ?>
                <label for="course-enrollment-code"><?= Html::encode(Yii::t('app', 'Enrollment code')) ?></label>
                <div class="course-enrollment-field">
                    <?= Html::passwordInput('enrollment_code', '', [
                            'id' => 'course-enrollment-code',
                            'placeholder' => Yii::t('app', 'Enter enrollment code'),
                            'required' => true,
                            'autocomplete' => 'off',
                            'data-course-enrollment-code' => true,
                    ]) ?>
                    <button
                        type="button"
                        class="course-enrollment-visibility"
                        data-course-enrollment-visibility
                        data-show-label="<?= Html::encode(Yii::t('app', 'Show enrollment code')) ?>"
                        data-hide-label="<?= Html::encode(Yii::t('app', 'Hide enrollment code')) ?>"
                        aria-label="<?= Html::encode(Yii::t('app', 'Show enrollment code')) ?>"
                        aria-pressed="false"
                    >
                        <span class="material-symbols-outlined notranslate" translate="no">visibility</span>
                    </button>
                </div>
                <div
                    class="course-enrollment-error"
                    data-course-enrollment-error
                    data-course-id="<?= $promptCourseId ?>"
                    data-has-error="<?= $enrollmentError === '' ? '0' : '1' ?>"
                    role="alert"
                    aria-live="polite"
                    <?= $enrollmentError === '' ? 'hidden' : '' ?>
                >
                    <span class="material-symbols-outlined notranslate" translate="no">error</span>
                    <span><?= Html::encode($enrollmentError) ?></span>
                </div>
                <div class="course-enrollment-actions">
                    <button type="button" class="course-outline-button" data-course-enrollment-close><?= Html::encode(Yii::t('app', 'Cancel')) ?></button>
                    <button type="submit" class="course-primary-button"><?= Html::encode(Yii::t('app', 'Confirm enrollment')) ?></button>
                </div>
            <?= Html::endForm() ?>
        </section>
    </div>
<?php
$this->registerJs(<<<JS
(function () {
    var modal = document.querySelector('[data-course-enrollment-modal]');
    if (!modal) return;
    var form = modal.querySelector('[data-course-enrollment-form]');
    var input = modal.querySelector('[data-course-enrollment-code]');
    var visibilityButton = modal.querySelector('[data-course-enrollment-visibility]');
    var errorMessage = modal.querySelector('[data-course-enrollment-error]');
    var title = modal.querySelector('[data-course-enrollment-title]');
    function openModal(button) {
        form.action = button.dataset.courseAction;
        title.textContent = button.dataset.courseTitle || '';
        errorMessage.hidden = !(
            errorMessage.dataset.hasError === '1' &&
            errorMessage.dataset.courseId === button.dataset.courseId
        );
        modal.hidden = false;
        document.body.classList.add('has-course-modal');
        window.setTimeout(function () { input.focus(); }, 30);
    }
    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('has-course-modal');
        input.value = '';
        input.type = 'password';
        visibilityButton.setAttribute('aria-pressed', 'false');
        visibilityButton.setAttribute('aria-label', visibilityButton.dataset.showLabel);
        visibilityButton.querySelector('.material-symbols-outlined').textContent = 'visibility';
        errorMessage.hidden = true;
        errorMessage.dataset.hasError = '0';
    }
    document.querySelectorAll('[data-course-enrollment-open]').forEach(function (button) {
        button.addEventListener('click', function () { openModal(button); });
    });
    modal.querySelectorAll('[data-course-enrollment-close]').forEach(function (button) {
        button.addEventListener('click', closeModal);
    });
    visibilityButton.addEventListener('click', function () {
        var isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        visibilityButton.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
        visibilityButton.setAttribute('aria-label', isVisible ? visibilityButton.dataset.showLabel : visibilityButton.dataset.hideLabel);
        visibilityButton.querySelector('.material-symbols-outlined').textContent = isVisible ? 'visibility' : 'visibility_off';
        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
    });
    input.addEventListener('input', function () {
        errorMessage.hidden = true;
        errorMessage.dataset.hasError = '0';
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) closeModal();
    });
    var promptButton = document.querySelector('[data-course-enrollment-open][data-course-id="{$promptCourseId}"]');
    if (promptButton) openModal(promptButton);
})();
JS
);
?>
<?php endif; ?>

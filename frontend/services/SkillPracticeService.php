<?php

namespace frontend\services;

use common\models\Course;
use common\models\ContentTopic;
use common\models\SkillActivity;
use common\models\SkillPreference;
use common\models\SkillProgress;
use common\models\UserCourse;
use DomainException;
use RuntimeException;
use Throwable;
use Yii;

/**
 * Provides the shared foundation for all four English skills.
 */
class SkillPracticeService
{
    /**
     * @param int $userId
     * @return int|null
     */
    public function findDefaultCourseId($userId)
    {
        $courseId = UserCourse::find()
            ->select('course_id')
            ->where(['user_id' => $userId])
            ->orderBy(['course_id' => SORT_ASC])
            ->scalar();

        return $courseId === false ? null : (int)$courseId;
    }

    /**
     * @param int $userId
     * @param int|null $courseId
     * @return array
     */
    public function getDashboardData($userId, $courseId = null)
    {
        $courses = Course::find()
            ->alias('course')
            ->innerJoin(['enrollment' => UserCourse::tableName()], '[[enrollment]].[[course_id]] = [[course]].[[id]]')
            ->where(['enrollment.user_id' => $userId])
            ->orderBy(['course.id' => SORT_ASC])
            ->all();

        if (!$courses) {
            return [
                'courses'        => [],
                'courseOptions'  => [],
                'selectedCourse' => null,
                'skillCards'     => $this->buildSkillCards(null, [], []),
                'levels'         => SkillActivity::getLevels(),
                'levelOptions'   => $this->buildLevelOptions(),
            ];
        }

        $courseLookup = [];
        foreach ($courses as $course) {
            $courseLookup[(int)$course->id] = $course;
        }

        $selectedCourseId = $courseId === null ? (int)$courses[0]->id : (int)$courseId;
        if (!isset($courseLookup[$selectedCourseId])) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        $activityCounts = SkillActivity::find()
            ->select(['skill', 'level', 'activity_count' => 'COUNT(*)'])
            ->where(['status' => SkillActivity::STATUS_ACTIVE])
            ->andWhere([
                'or',
                ['course_id' => null],
                ['course_id' => $selectedCourseId],
            ])
            ->groupBy(['skill', 'level'])
            ->asArray()
            ->all();

        $countsBySkillAndLevel = [];
        foreach ($activityCounts as $activityCount) {
            $countsBySkillAndLevel[$activityCount['skill']][$activityCount['level']] =
                (int)$activityCount['activity_count'];
        }

        $preferences = SkillPreference::find()
            ->where(['user_id' => $userId, 'course_id' => $selectedCourseId])
            ->indexBy('skill')
            ->all();

        $progressRows = SkillProgress::find()
            ->where(['user_id' => $userId, 'course_id' => $selectedCourseId])
            ->orderBy(['last_practiced_at' => SORT_DESC, 'updated_at' => SORT_DESC])
            ->all();
        $latestProgressBySkill   = [];
        $progressBySkillAndLevel = [];
        foreach ($progressRows as $progress) {
            if (!isset($latestProgressBySkill[$progress->skill])) {
                $latestProgressBySkill[$progress->skill] = $progress;
            }
            if (!isset($progressBySkillAndLevel[$progress->skill][$progress->level])) {
                $progressBySkillAndLevel[$progress->skill][$progress->level] = $progress;
            }
        }

        return [
            'courses'        => $courses,
            'courseOptions'  => $this->buildCourseOptions($courses),
            'selectedCourse' => $courseLookup[$selectedCourseId],
            'skillCards'     => $this->buildSkillCards(
                $selectedCourseId,
                $countsBySkillAndLevel,
                $progressBySkillAndLevel,
                $latestProgressBySkill,
                $preferences
            ),
            'levels'         => SkillActivity::getLevels(),
            'levelOptions'   => $this->buildLevelOptions(),
        ];
    }

    /**
     * @param int    $userId
     * @param int    $courseId
     * @param string $skill
     * @param string $level
     * @param int|null $activityId
     * @param string|null $topic
     * @return array
     */
    public function getSkillData(
        $userId,
        $courseId,
        $skill,
        $level = 'A1',
        $activityId = null,
        $topic = null
    )
    {
        $this->assertSkillAndLevel($skill, $level);
        $course = $this->findEnrolledCourse($userId, $courseId);
        $this->persistPreference($userId, $courseId, $skill, $level);
        $query  = $this->findActivityQuery($courseId, $skill, $level);

        $activities = $query->all();
        $generationError = null;
        if (!$activities) {
            try {
                $activities = [(new SkillActivityGenerationService())->generate(
                    $course,
                    $skill,
                    $level
                )];
            } catch (Throwable $exception) {
                Yii::error($exception, __METHOD__);
                $generationError = Yii::t(
                    'app',
                    'No {level} activity is cached yet, and AI could not generate one right now.',
                    ['level' => $level]
                );
            }
        }

        $topicOptions  = $this->buildTopicOptions();
        $selectedTopic = trim((string)$topic);
        $selectedTopicId = null;
        if ($selectedTopic !== '') {
            $catalogTopic = ContentTopic::findByIdentifier($selectedTopic);
            if ($catalogTopic !== null) {
                $selectedTopicId = (int)$catalogTopic->id;
                $selectedTopic = $catalogTopic->name_en;
            } else {
                $selectedTopic = SkillActivity::normalizePracticeTopic($selectedTopic);
                $selectedTopicId = ContentTopic::resolveId($selectedTopic);
            }
        }
        if (in_array($skill, [
                SkillActivity::SKILL_READING,
                SkillActivity::SKILL_LISTENING,
                SkillActivity::SKILL_WRITING,
                SkillActivity::SKILL_SPEAKING,
            ], true)
            && $selectedTopic !== ''
        ) {
            $activities = array_values(array_filter(
                $activities,
                static function (SkillActivity $activity) use ($selectedTopic, $selectedTopicId) {
                    if ($selectedTopicId !== null) {
                        return (int)$activity->topic_id === (int)$selectedTopicId;
                    }
                    return SkillActivity::normalizePracticeTopic($activity->topic, $activity->content_json) === $selectedTopic;
                }
            ));
            if (!$activities && $generationError === null) {
                $generationError = Yii::t('app', 'No activities match this topic yet.');
            }
        }

        if (!$activities) {
            return [
                'course'          => $course,
                'activity'        => null,
                'activityView'    => null,
                'level'           => $level,
                'levels'          => SkillActivity::getLevels(),
                'levelOptions'    => $this->buildLevelOptions(),
                'skill'           => $skill,
                'skillMeta'       => $this->getSkillMeta($skill),
                'generationError' => $generationError,
                'navigation'      => null,
                'latestAttempt'   => null,
                'topicOptions'    => $topicOptions,
                'selectedTopic'   => $selectedTopic,
            ];
        }

        $activity = $this->resolveCurrentActivity(
            $userId,
            $courseId,
            $skill,
            $level,
            $activities,
            $activityId
        );
        $this->persistPosition($userId, $courseId, $activity);
        $latestAttempt = null;
        if ($skill === SkillActivity::SKILL_READING) {
            $latestAttempt = (new ReadingPracticeService())->getLatestAttemptResult(
                $userId,
                $courseId,
                (int)$activity->id
            );
        } elseif ($skill === SkillActivity::SKILL_LISTENING) {
            $latestAttempt = (new ListeningPracticeService())->getLatestAttemptResult(
                $userId,
                $courseId,
                (int)$activity->id
            );
        } elseif ($skill === SkillActivity::SKILL_WRITING) {
            $latestAttempt = (new WritingSkillPracticeService())->getLatestAttemptResult(
                $userId,
                $courseId,
                (int)$activity->id
            );
        } elseif ($skill === SkillActivity::SKILL_SPEAKING) {
            $latestAttempt = (new SpeakingPracticeService())->getLatestAttemptResult(
                $userId,
                $courseId,
                (int)$activity->id
            );
        }

        return [
            'course'          => $course,
            'activity'        => $activity,
            'activityView'    => $this->buildActivityView($activity),
            'level'           => $level,
            'levels'          => SkillActivity::getLevels(),
            'levelOptions'    => $this->buildLevelOptions(),
            'skill'           => $skill,
            'skillMeta'       => $this->getSkillMeta($skill),
            'generationError' => null,
            'navigation'      => $this->buildActivityNavigation(
                $activities,
                $activity,
                $courseId,
                $skill,
                $level,
                $selectedTopic
            ),
            'latestAttempt'   => $latestAttempt,
            'topicOptions'    => $topicOptions,
            'selectedTopic'   => $selectedTopic,
        ];
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param string $skill
     * @param string $level
     * @return void
     */
    public function savePreferredLevel($userId, $courseId, $skill, $level)
    {
        $this->assertSkillAndLevel($skill, $level);
        $this->findEnrolledCourse($userId, $courseId);
        $this->persistPreference($userId, $courseId, $skill, $level);
    }

    /**
     * @param int    $userId
     * @param int    $courseId
     * @param string $skill
     * @param int    $activityId
     * @return void
     */
    public function savePosition($userId, $courseId, $skill, $activityId)
    {
        $this->assertSkillAndLevel($skill, 'A1', false);
        $this->findEnrolledCourse($userId, $courseId);

        $activity = SkillActivity::find()
            ->where([
                'id'     => $activityId,
                'skill'  => $skill,
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->andWhere([
                'or',
                ['course_id' => null],
                ['course_id' => $courseId],
            ])
            ->one();
        if ($activity === null) {
            throw new DomainException(Yii::t('app', 'Practice activity not found.'));
        }

        $this->persistPosition($userId, $courseId, $activity);
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @return Course
     */
    private function findEnrolledCourse($userId, $courseId)
    {
        $course = Course::find()
            ->alias('course')
            ->innerJoin(['enrollment' => UserCourse::tableName()], '[[enrollment]].[[course_id]] = [[course]].[[id]]')
            ->where(['course.id' => $courseId, 'enrollment.user_id' => $userId])
            ->one();
        if ($course === null) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        return $course;
    }

    /**
     * @param int    $courseId
     * @param string $skill
     * @param string $level
     * @return \yii\db\ActiveQuery
     */
    private function findActivityQuery($courseId, $skill, $level)
    {
        return SkillActivity::find()
            ->where([
                'skill'  => $skill,
                'level'  => $level,
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->andWhere([
                'or',
                ['course_id' => null],
                ['course_id' => $courseId],
            ])
            ->orderBy(['course_id' => SORT_DESC, 'id' => SORT_ASC]);
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param string $skill
     * @param string $level
     * @param SkillActivity[] $activities
     * @param int|null $activityId
     * @return SkillActivity
     */
    private function resolveCurrentActivity(
        $userId,
        $courseId,
        $skill,
        $level,
        array $activities,
        $activityId
    ) {
        $activityLookup = [];
        foreach ($activities as $activity) {
            $activityLookup[(int)$activity->id] = $activity;
        }

        if ($activityId !== null) {
            $activityId = (int)$activityId;
            if (!isset($activityLookup[$activityId])) {
                throw new DomainException(Yii::t('app', 'Practice activity not found.'));
            }

            return $activityLookup[$activityId];
        }

        $progressRows = SkillProgress::find()
            ->where([
                'user_id'   => $userId,
                'course_id' => $courseId,
                'skill'     => $skill,
                'level'     => $level,
            ])
            ->orderBy(['last_practiced_at' => SORT_DESC, 'updated_at' => SORT_DESC])
            ->all();
        foreach ($progressRows as $progress) {
            $currentId = (int)$progress->current_activity_id;
            if ($currentId && isset($activityLookup[$currentId])) {
                return $activityLookup[$currentId];
            }
        }

        return reset($activities);
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param SkillActivity $activity
     * @return void
     */
    private function persistPosition($userId, $courseId, SkillActivity $activity)
    {
        $context = [
            'user_id'       => $userId,
            'course_id'     => $courseId,
            'skill'         => $activity->skill,
            'level'         => $activity->level,
            'activity_type' => $activity->activity_type,
        ];
        $progress = SkillProgress::findOne($context);
        if ($progress === null) {
            $progress = new SkillProgress($context);
        }

        $progress->current_activity_id = $activity->id;
        $progress->last_practiced_at   = time();
        if (!$progress->save()) {
            Yii::error(['skillProgressErrors' => $progress->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save skill progress. Please try again.'));
        }
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param string $skill
     * @param string $level
     * @return void
     */
    private function persistPreference($userId, $courseId, $skill, $level)
    {
        $context = [
            'user_id'   => $userId,
            'course_id' => $courseId,
            'skill'     => $skill,
        ];
        $preference = SkillPreference::findOne($context);
        if ($preference === null) {
            $preference = new SkillPreference($context);
        }

        $preference->preferred_level = $level;
        if (!$preference->save()) {
            Yii::error(['skillPreferenceErrors' => $preference->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save your preferred practice level.'));
        }
    }

    /**
     * @param SkillActivity $activity
     * @return array
     */
    private function buildActivityView(SkillActivity $activity)
    {
        $content = json_decode($activity->content_json, true);
        if (!is_array($content)) {
            throw new RuntimeException(Yii::t('app', 'Practice activity content is invalid.'));
        }

        $questions = [];
        foreach (($content['questions'] ?? []) as $question) {
            if (!is_array($question)) {
                continue;
            }
            $questions[] = [
                'id'      => (string)($question['id'] ?? ''),
                'prompt'  => (string)($question['prompt'] ?? ''),
                'options' => array_values(array_filter(
                    (array)($question['options'] ?? []),
                    'is_string'
                )),
            ];
        }

        return [
            'title'        => (string)($content['title'] ?? $activity->topic),
            'topic'        => SkillActivity::normalizePracticeTopic(
                $activity->topic,
                $activity->content_json
            ),
            'topicLabel'   => SkillActivity::getPracticeTopicLabel(
                $activity->topic,
                $activity->content_json
            ),
            'instruction'  => (string)($content['instruction'] ?? ''),
            'activityTypeLabel' => Yii::t(
                'app',
                ucwords(str_replace('_', ' ', (string)$activity->activity_type))
            ),
            'passage'      => $activity->skill === SkillActivity::SKILL_READING
                ? (string)($content['passage'] ?? '')
                : '',
            'sourceText'   => in_array($activity->skill, [
                    SkillActivity::SKILL_WRITING,
                    SkillActivity::SKILL_SPEAKING,
                ], true)
                ? (string)($content['source_text'] ?? '')
                : '',
            'prompt'       => in_array($activity->skill, [
                    SkillActivity::SKILL_WRITING,
                    SkillActivity::SKILL_SPEAKING,
                ], true)
                ? (string)($content['prompt'] ?? '')
                : '',
            'focusWords'   => array_values(array_filter(
                (array)($content['focus_words'] ?? []),
                'is_string'
            )),
            'questions'    => $questions,
            'questionCount' => count($questions),
            'wordLimitMin'  => isset($content['word_limit_min'])
                ? max(1, (int)$content['word_limit_min'])
                : null,
            'wordLimitMax'  => isset($content['word_limit_max'])
                ? max(1, (int)$content['word_limit_max'])
                : ($activity->activity_type === SkillActivity::TYPE_WRITING_SENTENCE
                    ? SkillActivity::WRITING_SENTENCE_WORD_LIMIT_MAX
                    : null),
            'targetSeconds' => isset($content['target_seconds'])
                ? max(0, (int)$content['target_seconds'])
                : null,
            'speechRate'    => isset($content['speech_rate'])
                ? max(0.5, min(1.5, (float)$content['speech_rate']))
                : $this->getDefaultSpeechRate($activity->level),
        ];
    }

    /**
     * @param string $level
     * @return float
     */
    private function getDefaultSpeechRate($level)
    {
        if (in_array($level, ['A1', 'A2'], true)) {
            return 0.75;
        }
        if ($level === 'C1') {
            return 1.25;
        }
        if ($level === 'C2') {
            return 1.35;
        }

        return 1.0;
    }

    /**
     * @param SkillActivity[] $activities
     * @param SkillActivity $currentActivity
     * @param int $courseId
     * @param string $skill
     * @param string $level
     * @param string $topic
     * @return array
     */
    private function buildActivityNavigation(
        array $activities,
        SkillActivity $currentActivity,
        $courseId,
        $skill,
        $level,
        $topic
    )
    {
        $currentIndex = 0;
        foreach ($activities as $index => $activity) {
            if ((int)$activity->id === (int)$currentActivity->id) {
                $currentIndex = (int)$index;
                break;
            }
        }

        $previousActivityId = $currentIndex > 0
            ? (int)$activities[$currentIndex - 1]->id
            : null;
        $nextActivityId = isset($activities[$currentIndex + 1])
            ? (int)$activities[$currentIndex + 1]->id
            : null;

        return [
            'position'           => $currentIndex + 1,
            'total'              => count($activities),
            'previousActivityId' => $previousActivityId,
            'nextActivityId'     => $nextActivityId,
            'previousRoute'      => $this->buildActivityRoute(
                $courseId,
                $skill,
                $level,
                $previousActivityId,
                $topic
            ),
            'nextRoute'          => $this->buildActivityRoute(
                $courseId,
                $skill,
                $level,
                $nextActivityId,
                $topic
            ),
        ];
    }

    /**
     * @param int $courseId
     * @param string $skill
     * @param string $level
     * @param int|null $activityId
     * @param string $topic
     * @return array|null
     */
    private function buildActivityRoute($courseId, $skill, $level, $activityId, $topic)
    {
        if ($activityId === null) {
            return null;
        }

        $route = [
            '/practice/skill',
            'course_id'   => (int)$courseId,
            'skill'       => $skill,
            'level'       => $level,
            'activity_id' => (int)$activityId,
        ];
        if ($topic !== '') {
            $route['topic'] = $topic;
        }

        return $route;
    }

    /**
     * @return array
     */
    private function buildLevelOptions()
    {
        $options = [];
        foreach (SkillActivity::getLevels() as $level) {
            $options[$level] = $level;
        }

        return $options;
    }

    /**
     * @return array
     */
    private function buildTopicOptions()
    {
        return ContentTopic::activeOptions();
    }

    /**
     * @param int|null $courseId
     * @param array $activityCounts
     * @param SkillProgress[][] $progressBySkillAndLevel
     * @param SkillProgress[] $latestProgressBySkill
     * @param SkillPreference[] $preferences
     * @return array
     */
    private function buildSkillCards(
        $courseId,
        array $activityCounts,
        array $progressBySkillAndLevel,
        array $latestProgressBySkill = [],
        array $preferences = []
    ) {
        $cards = [];
        foreach (SkillActivity::getSkills() as $skill) {
            $meta = $this->getSkillMeta($skill);
            if (isset($preferences[$skill])) {
                $level = $preferences[$skill]->preferred_level;
            } elseif (isset($latestProgressBySkill[$skill])) {
                $level = $latestProgressBySkill[$skill]->level;
            } else {
                $level = 'A1';
            }
            $progress = $progressBySkillAndLevel[$skill][$level] ?? null;
            $cards[]  = array_merge($meta, [
                'skill'          => $skill,
                'activityCount'  => (int)($activityCounts[$skill][$level] ?? 0),
                'completedCount' => $progress ? (int)$progress->completed_count : 0,
                'attemptCount'   => $progress ? (int)$progress->attempt_count : 0,
                'lastScore'      => $progress && $progress->last_score !== null
                    ? (int)$progress->last_score
                    : null,
                'level'          => $level,
                'courseId'       => $courseId,
            ]);
        }

        return $cards;
    }

    /**
     * @param Course[] $courses
     * @return array
     */
    private function buildCourseOptions(array $courses)
    {
        $options = [];
        foreach ($courses as $course) {
            $options[(int)$course->id] = $course->getLocalizedTitle();
        }

        return $options;
    }

    /**
     * @param string $skill
     * @return array
     */
    private function getSkillMeta($skill)
    {
        $config = [
            SkillActivity::SKILL_READING => [
                'label'       => Yii::t('app', 'Reading'),
                'description' => Yii::t('app', 'Read practical passages, build vocabulary, and understand ideas clearly.'),
                'icon'        => 'menu_book',
                'className'   => 'practice-skill-reading',
            ],
            SkillActivity::SKILL_LISTENING => [
                'label'       => Yii::t('app', 'Listening'),
                'description' => Yii::t('app', 'Train your ear with short conversations and useful dictation exercises.'),
                'icon'        => 'headphones',
                'className'   => 'practice-skill-listening',
            ],
            SkillActivity::SKILL_WRITING => [
                'label'       => Yii::t('app', 'Writing'),
                'description' => Yii::t('app', 'Write accurate, natural English and learn from focused feedback.'),
                'icon'        => 'edit_note',
                'className'   => 'practice-skill-writing',
            ],
            SkillActivity::SKILL_SPEAKING => [
                'label'       => Yii::t('app', 'Speaking'),
                'description' => Yii::t('app', 'Build confidence through guided speaking prompts and role-play.'),
                'icon'        => 'record_voice_over',
                'className'   => 'practice-skill-speaking',
            ],
        ];

        if (!isset($config[$skill])) {
            throw new DomainException(Yii::t('app', 'Unsupported practice skill.'));
        }

        return $config[$skill];
    }

    /**
     * @param string $skill
     * @param string $level
     * @param bool $validateLevel
     * @return void
     */
    private function assertSkillAndLevel($skill, $level, $validateLevel = true)
    {
        if (!in_array($skill, SkillActivity::getSkills(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice skill.'));
        }
        if ($validateLevel && !in_array($level, SkillActivity::getLevels(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice level.'));
        }
    }
}

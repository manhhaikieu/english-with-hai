<?php

namespace backend\models;

use common\models\SkillActivity;
use common\models\ContentTopic;
use Yii;
use yii\base\Model;

class SkillActivityForm extends Model
{
    public  $skill           = SkillActivity::SKILL_READING;
    public  $activity_type   = 'multiple_choice';
    public  $level           = 'A1';
    public  $topic           = SkillActivity::TOPIC_DAILY_LIFE;
    public  $status          = SkillActivity::STATUS_DRAFT;
    public  $title;
    public  $instruction;
    public  $body_text;
    public  $prompt;
    public  $reference_answer;
    public  $focus_words;
    public  $question_rows;
    public  $word_limit_min;
    public  $word_limit_max;
    public  $target_seconds;
    private $originalContent = [];

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['skill', 'activity_type', 'level', 'topic', 'status', 'title', 'instruction'], 'required'],
            [['word_limit_min', 'word_limit_max', 'target_seconds'], 'integer', 'min' => 1],
            [['body_text', 'prompt', 'reference_answer', 'focus_words', 'question_rows'], 'string'],
            [['title'], 'string', 'max' => 255],
            [['topic'], 'string', 'min' => 2, 'max' => SkillActivity::TOPIC_MAX_LENGTH],
            ['topic', 'in', 'range' => array_keys(ContentTopic::activeOptions())],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            [
                'status',
                'in',
                'range' => [
                    SkillActivity::STATUS_DRAFT,
                    SkillActivity::STATUS_ACTIVE,
                    SkillActivity::STATUS_INACTIVE,
                    SkillActivity::STATUS_ARCHIVED,
                ],
            ],
            ['activity_type', 'validateActivityType'],
            ['body_text', 'validatePrimaryContent'],
            ['question_rows', 'validateQuestions'],
        ];
    }

    /**
     * @return array|string[]
     */
    public function attributeLabels()
    {
        return [
            'skill'            => Yii::t('app', 'Skill'),
            'activity_type'    => Yii::t('app', 'Activity Type'),
            'level'            => Yii::t('app', 'CEFR level'),
            'topic'            => Yii::t('app', 'Topic'),
            'status'           => Yii::t('app', 'Status'),
            'title'            => Yii::t('app', 'Title'),
            'instruction'      => Yii::t('app', 'Instruction'),
            'body_text'        => Yii::t('app', 'Main learning content'),
            'prompt'           => Yii::t('app', 'Prompt'),
            'reference_answer' => Yii::t('app', 'Reference answer'),
            'focus_words'      => Yii::t('app', 'Focus words'),
            'question_rows'    => Yii::t('app', 'Comprehension questions'),
            'word_limit_min'   => Yii::t('app', 'Minimum words'),
            'word_limit_max'   => Yii::t('app', 'Maximum words'),
            'target_seconds'   => Yii::t('app', 'Target seconds'),
        ];
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateActivityType($attribute)
    {
        $allowed = self::activityTypes()[$this->skill] ?? [];
        if (!in_array($this->$attribute, $allowed, true)) {
            $this->addError($attribute, 'Activity type does not match the selected skill.');
        }
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validatePrimaryContent($attribute)
    {
        if (in_array($this->skill, [SkillActivity::SKILL_READING, SkillActivity::SKILL_LISTENING], true)
            && trim((string)$this->$attribute) === '') {
            $this->addError($attribute, 'The reading passage or listening transcript cannot be blank.');
        }
        if (in_array($this->skill, [SkillActivity::SKILL_WRITING, SkillActivity::SKILL_SPEAKING], true)
            && trim((string)$this->prompt) === '') {
            $this->addError('prompt', 'The writing or speaking prompt cannot be blank.');
        }
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateQuestions($attribute)
    {
        if (!in_array($this->skill, [SkillActivity::SKILL_READING, SkillActivity::SKILL_LISTENING], true)) {
            return;
        }
        try {
            $questions = $this->parseQuestions();
            if (!$questions) {
                $this->addError($attribute, 'Add at least one comprehension question.');
            }
        } catch (\InvalidArgumentException $exception) {
            $this->addError($attribute, $exception->getMessage());
        }
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @return void
     */
    public function loadActivity(SkillActivity $activity)
    {
        $content               = json_decode((string)$activity->content_json, true);
        $content               = is_array($content) ? $content : [];
        $this->originalContent = $content;
        $this->setAttributes([
            'skill'            => $activity->skill,
            'activity_type'    => $activity->activity_type,
            'level'            => $activity->level,
            'topic'            => $activity->contentTopic === null ? $activity->topic : $activity->contentTopic->name_en,
            'status'           => $activity->status,
            'title'            => $content['title'] ?? '',
            'instruction'      => $content['instruction'] ?? '',
            'body_text'        => $content['passage'] ?? ($content['transcript'] ?? ($content['source_text'] ?? '')),
            'prompt'           => $content['prompt'] ?? '',
            'reference_answer' => $content['reference_answer'] ?? '',
            'focus_words'      => implode(', ', $content['focus_words'] ?? []),
            'question_rows'    => $this->formatQuestions($content['questions'] ?? []),
            'word_limit_min'   => $content['word_limit_min'] ?? null,
            'word_limit_max'   => $content['word_limit_max'] ?? null,
            'target_seconds'   => $content['target_seconds'] ?? null,
        ], false);
    }

    /**
     * @return array
     */
    public function buildContent()
    {
        $content                = $this->originalContent;
        $content['title']       = trim((string)$this->title);
        $content['instruction'] = trim((string)$this->instruction);
        $content['focus_words'] = array_values(array_filter(array_map('trim',
            preg_split('/[,\n]+/', (string)$this->focus_words))));

        if ($this->skill === SkillActivity::SKILL_READING) {
            $content['passage']    = trim((string)$this->body_text);
            $content['questions']  = $this->parseQuestions();
            $content['word_count'] = $this->wordCount($content['passage']);
        } elseif ($this->skill === SkillActivity::SKILL_LISTENING) {
            $content['transcript'] = trim((string)$this->body_text);
            $content['questions']  = $this->parseQuestions();
            $content['word_count'] = $this->wordCount($content['transcript']);
        } elseif ($this->skill === SkillActivity::SKILL_WRITING) {
            $content['prompt']           = trim((string)$this->prompt);
            $content['reference_answer'] = trim((string)$this->reference_answer);
            if ($this->word_limit_min) {
                $content['word_limit_min'] = (int)$this->word_limit_min;
            }
            if ($this->word_limit_max) {
                $content['word_limit_max'] = (int)$this->word_limit_max;
            }
        } else {
            $content['prompt']           = trim((string)$this->prompt);
            $content['reference_answer'] = trim((string)$this->reference_answer);
            if ($this->activity_type === SkillActivity::TYPE_SPEAKING_READ_ALOUD) {
                $content['source_text'] = trim((string)$this->body_text ?: (string)$this->prompt);
            }
            if ($this->target_seconds) {
                $content['target_seconds'] = (int)$this->target_seconds;
            }
        }
        return $content;
    }

    /**
     * @return array
     */
    public static function activityTypes()
    {
        return [
            SkillActivity::SKILL_READING   => ['multiple_choice'],
            SkillActivity::SKILL_LISTENING => ['listen_and_choose'],
            SkillActivity::SKILL_WRITING   => SkillActivity::getWritingActivityTypes(),
            SkillActivity::SKILL_SPEAKING  => SkillActivity::getSpeakingActivityTypes(),
        ];
    }

    /**
     * @return array
     */
    public static function flatActivityTypes()
    {
        $types = [];
        foreach (self::activityTypes() as $items) {
            foreach ($items as $item) {
                $types[$item] = Yii::t('app', ucwords(str_replace('_', ' ', $item)));
            }
        }
        return $types;
    }

    /**
     * @return array
     */
    private function parseQuestions()
    {
        $questions = [];
        $lines     = preg_split('/\R+/', trim((string)$this->question_rows));
        foreach ($lines as $lineNumber => $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 5) {
                throw new \InvalidArgumentException('Question line ' . ($lineNumber + 1) . ' must contain a question, at least two options, an answer and an explanation.');
            }
            $prompt      = array_shift($parts);
            $explanation = array_pop($parts);
            $answerValue = array_pop($parts);
            $options     = array_values(array_filter($parts, static function ($value) {
                return $value !== '';
            }));
            if ($prompt === '' || count($options) < 2 || $explanation === '') {
                throw new \InvalidArgumentException('Question line ' . ($lineNumber + 1) . ' is incomplete.');
            }
            $answer = ctype_digit($answerValue) && isset($options[(int)$answerValue - 1])
                ? $options[(int)$answerValue - 1]
                : $answerValue;
            if (!in_array($answer, $options, true)) {
                throw new \InvalidArgumentException('The answer on question line ' . ($lineNumber + 1) . ' must match one option or use its 1-based number.');
            }
            $questions[] = [
                'id'          => 'q' . (count($questions) + 1),
                'prompt'      => $prompt,
                'options'     => $options,
                'answer'      => $answer,
                'explanation' => $explanation,
            ];
        }
        return $questions;
    }

    /**
     * @param array $questions
     * @return string
     */
    private function formatQuestions(array $questions)
    {
        $rows = [];
        foreach ($questions as $question) {
            $options = array_values($question['options'] ?? []);
            $answer  = array_search($question['answer'] ?? '', $options, true);
            $rows[]  = implode(' | ', array_merge([
                $question['prompt'] ?? '',
            ], $options, [
                $answer === false ? ($question['answer'] ?? '') : $answer + 1,
                $question['explanation'] ?? '',
            ]));
        }
        return implode("\n", $rows);
    }

    /**
     * @param $text
     * @return int
     */
    private function wordCount($text)
    {
        preg_match_all("/[\\p{L}\\p{N}]+(?:['\u{2019}-][\\p{L}\\p{N}]+)*/u", (string)$text, $matches);
        return count($matches[0]);
    }
}

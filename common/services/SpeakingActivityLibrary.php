<?php

namespace common\services;

use common\models\SkillActivity;
use RuntimeException;

/**
 * Builds the deterministic shared speaking library used by every course.
 */
class SpeakingActivityLibrary
{
    public const SOURCE = 'system-speaking-library-v1';
    public const ACTIVITIES_PER_TOPIC_LEVEL = 10;

    /**
     * @return array[]
     */
    public static function build()
    {
        $activities = [];
        foreach (self::themes() as $topic => $themes) {
            foreach (SkillActivity::getLevels() as $level) {
                foreach ($themes as $index => $theme) {
                    $activities[] = self::buildActivity($topic, $level, $theme, $index);
                }
            }
        }

        return $activities;
    }

    /**
     * @param string $text
     * @return int
     */
    public static function wordCount($text)
    {
        preg_match_all("/[\\p{L}\\p{N}]+(?:['\u{2019}-][\\p{L}\\p{N}]+)*/u", (string)$text, $matches);

        return count($matches[0]);
    }

    private static function buildActivity($topic, $level, $theme, $index)
    {
        $activityType = self::activityTypes()[$index];
        if ($activityType === SkillActivity::TYPE_SPEAKING_READ_ALOUD) {
            $content = self::buildReadAloudContent($theme, $level, $index);
        } elseif ($activityType === SkillActivity::TYPE_SPEAKING_ROLE_PLAY) {
            $content = self::buildRolePlayContent($theme, $level, $index);
        } else {
            $content = self::buildShortAnswerContent($theme, $level, $index);
        }

        $content['title'] = $theme . ': ' . self::modeLabel($activityType) . ' ' . $level;
        $content['target_seconds'] = self::targetSeconds($level);
        $content['focus_words'] = self::focusWords($level);
        $content['difficulty_profile'] = self::difficultyProfile($level, $activityType);

        return [
            'skill' => SkillActivity::SKILL_SPEAKING,
            'activity_type' => $activityType,
            'level' => $level,
            'topic' => $topic,
            'content' => $content,
        ];
    }

    private static function buildReadAloudContent($theme, $level, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];

        if ($level === 'A1') {
            $sourceText = 'Today, ' . $person . ' is at ' . $place . '. The group is learning about '
                . strtolower($theme) . '. Everyone listens to a short talk and writes one idea. '
                . 'The words are simple, and the plan is clear. Next week, the group will meet again and share its results.';
        } elseif ($level === 'A2') {
            $sourceText = 'Last month, ' . $person . ' joined a small project at ' . $place . ' about '
                . strtolower($theme) . '. At the first meeting, two people described a problem they had noticed. '
                . 'The group asked questions, compared the stories, and chose one practical action. '
                . 'Everyone tried the action during the week. When they met again, they discussed what had improved and what still needed more time.';
        } elseif ($level === 'B1') {
            $sourceText = $theme . ' has become an important subject for people near ' . $place . '. '
                . $person . ' helped a local team look into the issue before it made any promises. '
                . 'Members collected personal stories, checked reliable information, and carried out a small trial. '
                . 'Although the first plan was not perfect, it revealed which changes were practical and which created new difficulties. '
                . 'The team adjusted its approach and invited residents to comment on the results. '
                . 'This careful process was a step in the right direction because it combined evidence with everyday experience.';
        } elseif ($level === 'B2') {
            $sourceText = 'Public debate about ' . strtolower($theme)
                . ' often suggests that a single solution will work for everyone. However, a project led by '
                . $person . ' at ' . $place . ' showed why that assumption can be misleading. '
                . 'Information encouraged some residents to change their behaviour, yet it did little for people who lacked time, money, or access. '
                . 'Structural changes reached a wider group, but standard rules occasionally ignored local circumstances and transferred costs to vulnerable participants. '
                . 'The organisers therefore combined education with practical support and published the limits of their evidence. '
                . 'Rather than treating revision as failure, they used feedback to improve the next stage. '
                . 'Their experience suggests that lasting progress depends on both clear goals and a willingness to adapt.';
        } else {
            $sourceText = 'Discussions of ' . strtolower($theme)
                . ' are frequently framed as a contest between personal responsibility and institutional reform. '
                . 'That opposition is rhetorically convenient, but it conceals the extent to which individual choices are shaped by unequal access to time, money, authority, and infrastructure. '
                . 'Evidence gathered by ' . $person . ' at ' . $place
                . ' indicated that information could alter behaviour, although the benefits were distributed unevenly. '
                . 'A structural intervention achieved broader reach, yet it also reduced a diverse community to an abstract average and imposed hidden costs on poorly represented groups. '
                . 'The findings therefore functioned as a compass rather than a map: they narrowed the range of defensible action without prescribing a universal route. '
                . 'A reasonable conclusion is that policy should remain iterative. Institutions can create supportive conditions, communities can adapt those measures to local realities, and researchers can monitor who benefits and who pays. '
                . 'Such revision should not be interpreted as weakness. In complex systems, the capacity to change course is often the clearest evidence that learning has occurred.';
        }

        list($minimum, $maximum) = self::readAloudWordRange($level);
        $wordCount = self::wordCount($sourceText);
        if ($wordCount < $minimum || $wordCount > $maximum) {
            throw new RuntimeException(sprintf(
                'Speaking read-aloud "%s" (%s) has %d words; expected %d-%d.',
                $theme,
                $level,
                $wordCount,
                $minimum,
                $maximum
            ));
        }

        return [
            'instruction' => 'Đọc thành tiếng đoạn văn sau với nhịp độ rõ ràng và tự nhiên.',
            'source_text' => $sourceText,
            'prompt' => $sourceText,
            'reference_answer' => $sourceText,
            'reference_word_count' => $wordCount,
            'recommended_response_words' => [$minimum, $maximum],
        ];
    }

    private static function buildShortAnswerContent($theme, $level, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];
        $promptDetails = [
            'A1' => 'What is it, where can people learn about it, and why do you like it?',
            'A2' => 'Describe a recent experience, say what happened, and explain what you learned.',
            'B1' => 'Explain one problem, describe a practical response, and give your opinion with a reason.',
            'B2' => 'Compare two possible approaches, identify a trade-off, and recommend a justified next step.',
            'C1' => 'Develop a nuanced position, address a counterargument, and draw a defensible conclusion from limited evidence.',
            'C2' => 'Synthesize competing perspectives, expose implicit assumptions, and deliver a precise, rhetorically controlled conclusion.',
        ];
        $prompt = 'Speak about ' . strtolower($theme) . '. ' . $promptDetails[$level];
        $reference = self::buildModelResponse($theme, $level, $person, $place, false);
        list($minimum, $maximum) = self::responseWordRange($level);
        self::assertResponseRange($theme, $level, $reference, $minimum, $maximum);

        return [
            'instruction' => 'Trả lời câu hỏi bằng tiếng Anh, phát triển đủ ý và nói thành câu hoàn chỉnh.',
            'prompt' => $prompt,
            'reference_answer' => $reference,
            'reference_word_count' => self::wordCount($reference),
            'recommended_response_words' => [$minimum, $maximum],
        ];
    }

    private static function buildRolePlayContent($theme, $level, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];
        $actions = [
            'A1' => 'Introduce yourself, state what you need, and ask one simple question.',
            'A2' => 'Describe what happened, request help politely, and agree on one next step.',
            'B1' => 'Explain the situation, respond to one concern, and suggest a practical compromise.',
            'B2' => 'Clarify competing priorities, acknowledge a trade-off, and negotiate a workable plan.',
            'C1' => 'Present a qualified recommendation, challenge one assumption diplomatically, and negotiate an evidence-based resolution.',
            'C2' => 'Reframe the dispute, address unstated assumptions, and negotiate a nuanced resolution with precise rhetorical control.',
        ];
        $prompt = 'Role-play this situation: You are discussing ' . strtolower($theme) . ' with '
            . $person . ' at ' . $place . '. ' . $actions[$level];
        $reference = self::buildModelResponse($theme, $level, $person, $place, true);
        list($minimum, $maximum) = self::responseWordRange($level);
        self::assertResponseRange($theme, $level, $reference, $minimum, $maximum);

        return [
            'instruction' => 'Nhập vai và phản hồi bằng tiếng Anh như trong một cuộc hội thoại thực tế.',
            'prompt' => $prompt,
            'reference_answer' => $reference,
            'reference_word_count' => self::wordCount($reference),
            'recommended_response_words' => [$minimum, $maximum],
        ];
    }

    private static function buildModelResponse($theme, $level, $person, $place, $rolePlay)
    {
        $opening = $rolePlay ? 'Hello, ' . $person . '. ' : '';
        if ($level === 'A1') {
            return $opening . 'I want to talk about ' . strtolower($theme) . '. '
                . 'People can learn about it at ' . $place . '. '
                . 'I think it is useful because it can help our community. '
                . ($rolePlay ? 'Can you tell me what we should do first?' : 'I would like to learn more and try one simple idea.');
        }
        if ($level === 'A2') {
            return $opening . 'Last month, I joined a group at ' . $place . ' to learn about '
                . strtolower($theme) . '. We listened to two stories, asked questions, and chose one action to try. '
                . 'The activity helped me understand the subject better, although our plan still needs more time. '
                . ($rolePlay ? 'Could you help us check the results and choose the next step?' : 'Next month, I hope we can meet again and improve the plan.');
        }
        if ($level === 'B1') {
            return $opening . $theme . ' matters because personal choices can affect a whole community. '
                . 'At ' . $place . ', our group found that people agreed about the problem but had different priorities. '
                . 'We looked into the evidence and carried out a small trial instead of promising an immediate solution. '
                . 'The results were useful, although one change created extra work for some residents. '
                . ($rolePlay
                    ? 'I understand your concern, so I suggest adjusting the plan and reviewing the results together next month.'
                    : 'In my view, the organisers should adjust the plan, listen to feedback, and follow up before expanding it.');
        }
        if ($level === 'B2') {
            return $opening . 'There are two reasonable perspectives on ' . strtolower($theme) . '. '
                . 'One approach gives individuals better information, while the other changes the systems that influence their decisions. '
                . 'Evidence from ' . $place . ' suggests that education can help motivated people, yet it cannot remove unequal access to time or resources. '
                . 'Structural reform reaches more participants, but standard rules may ignore local circumstances. '
                . ($rolePlay
                    ? 'I appreciate your preference for a single clear policy; however, could we combine practical support with local flexibility and review the outcome after a limited trial?'
                    : 'I would therefore combine practical support with local flexibility, test the proposal on a limited scale, and publish both its benefits and its costs.');
        }

        return $opening . 'The debate surrounding ' . strtolower($theme)
            . ' is often reduced to a choice between personal responsibility and institutional reform, yet that framing obscures their interaction. '
            . 'Information may influence behaviour, but its effect remains contingent on access to time, money, authority, and supportive infrastructure. '
            . 'Conversely, a universal structural intervention can erase local knowledge and transfer hidden costs to poorly represented groups. '
            . ($rolePlay
                ? 'I recognise your concern that an adaptive policy may appear indecisive. Nevertheless, I propose that we define transparent goals, run a limited intervention, and revise it when the evidence changes. Would that framework address your need for accountability without pretending that uncertainty has disappeared?'
                : 'A more defensible response is therefore iterative: improve the conditions in which choices are made, preserve meaningful opportunities for local adaptation, and monitor who benefits and who pays. This conclusion is less dramatic than a universal answer, but it is more likely to produce durable and equitable progress.');
    }

    private static function assertResponseRange($theme, $level, $response, $minimum, $maximum)
    {
        $wordCount = self::wordCount($response);
        if ($wordCount < $minimum || $wordCount > $maximum) {
            throw new RuntimeException(sprintf(
                'Speaking response "%s" (%s) has %d words; expected %d-%d.',
                $theme,
                $level,
                $wordCount,
                $minimum,
                $maximum
            ));
        }
    }

    private static function activityTypes()
    {
        return [
            SkillActivity::TYPE_SPEAKING_READ_ALOUD,
            SkillActivity::TYPE_SPEAKING_SHORT_ANSWER,
            SkillActivity::TYPE_SPEAKING_ROLE_PLAY,
            SkillActivity::TYPE_SPEAKING_SHORT_ANSWER,
            SkillActivity::TYPE_SPEAKING_READ_ALOUD,
            SkillActivity::TYPE_SPEAKING_SHORT_ANSWER,
            SkillActivity::TYPE_SPEAKING_ROLE_PLAY,
            SkillActivity::TYPE_SPEAKING_SHORT_ANSWER,
            SkillActivity::TYPE_SPEAKING_READ_ALOUD,
            SkillActivity::TYPE_SPEAKING_ROLE_PLAY,
        ];
    }

    private static function targetSeconds($level)
    {
        return ['A1' => 30, 'A2' => 40, 'B1' => 60, 'B2' => 75, 'C1' => 90, 'C2' => 105][$level];
    }

    private static function readAloudWordRange($level)
    {
        return [
            'A1' => [35, 60],
            'A2' => [55, 85],
            'B1' => [80, 115],
            'B2' => [115, 155],
            'C1' => [150, 200],
            'C2' => [150, 210],
        ][$level];
    }

    private static function responseWordRange($level)
    {
        return [
            'A1' => [25, 55],
            'A2' => [45, 75],
            'B1' => [70, 105],
            'B2' => [80, 130],
            'C1' => [100, 170],
            'C2' => [100, 180],
        ][$level];
    }

    private static function focusWords($level)
    {
        return [
            'A1' => ['I think', 'because', 'useful', 'first'],
            'A2' => ['last month', 'although', 'next step', 'improve'],
            'B1' => ['look into', 'carry out', 'in my view', 'follow up'],
            'B2' => ['while', 'trade-off', 'however', 'therefore', 'limited trial'],
            'C1' => ['contingent', 'conversely', 'nevertheless', 'iterative', 'accountability'],
            'C2' => ['presupposition', 'notwithstanding', 'reframe', 'synthesis', 'rhetorical control'],
        ][$level];
    }

    private static function difficultyProfile($level, $activityType)
    {
        $profiles = [
            'A1' => 'Familiar vocabulary, literal meaning, simple present forms, and short complete sentences.',
            'A2' => 'A connected account using past and future forms, common connectors, and polite requests.',
            'B1' => 'Reasons, opinions, compound and complex sentences, and common phrasal verbs.',
            'B2' => 'Balanced comparison, qualifications, negotiation, and explicit trade-offs.',
            'C1' => 'Academic register, hedging, counterargument, synthesis, diplomatic challenge, and nuanced inference.',
            'C2' => 'Mastery-level fluency, idiomatic precision, implicit meaning, rhetorical flexibility, and controlled synthesis.',
        ];

        return self::modeLabel($activityType) . ': ' . $profiles[$level];
    }

    private static function modeLabel($activityType)
    {
        return [
            SkillActivity::TYPE_SPEAKING_READ_ALOUD => 'Read Aloud',
            SkillActivity::TYPE_SPEAKING_SHORT_ANSWER => 'Short Answer',
            SkillActivity::TYPE_SPEAKING_ROLE_PLAY => 'Role-play',
        ][$activityType];
    }

    /**
     * @return string[][]
     */
    private static function themes()
    {
        return [
            SkillActivity::TOPIC_DAILY_LIFE => [
                'Starting the Day Well', 'Taking the Bus Across Town', 'Shopping for the Week',
                'Sharing Household Jobs', 'Planning a Family Meal', 'Meeting a New Neighbour',
                'Managing Time After Work', 'Saving Energy at Home', 'Organising a Weekend Trip',
                'Using a Phone with Balance',
            ],
            SkillActivity::TOPIC_HEALTH_MEDICINE => [
                'Building Better Sleep Habits', 'Choosing a Balanced Lunch', 'Preparing for a Doctor Visit',
                'Talking About Mental Well-being', 'Using Antibiotics Responsibly', 'Receiving Care Online',
                'How Vaccines Protect a Community', 'Creating Healthier City Streets',
                'Recovering After an Injury', 'Staying Independent while Ageing',
            ],
            SkillActivity::TOPIC_SCIENCE_TECH => [
                'Producing Cleaner Energy', 'Artificial Intelligence in Daily Life', 'Preparing for a Space Mission',
                'Monitoring Wildlife with Technology', 'Explaining Quantum Computers', 'Keeping Personal Data Safe',
                'Discussing Genetic Engineering', 'Working with Helpful Robots', 'Reading a Climate Forecast',
                'Inventing Stronger Materials',
            ],
            SkillActivity::TOPIC_EDUCATION_CAREER => [
                'Learning a New Skill as an Adult', 'Choosing Vocational Training', 'Studying Effectively from Home',
                'Learning from a Mentor', 'Preparing for a Career Change', 'Working in a Mixed Team',
                'Improving Reading Skills', 'Learning During an Internship', 'Practising Critical Thinking',
                'Planning a Career with Automation',
            ],
            SkillActivity::TOPIC_SPORTS_LIFESTYLE => [
                'Learning through Team Sports', 'Training Safely for a Long Run', 'Using Yoga to Improve Balance',
                'Spending More Time Outdoors', 'Recovering after Hard Training', 'Opening Sport to Everyone',
                'Taking Regular Movement Breaks', 'Travelling with Greater Care',
                'Understanding Competitive Gaming', 'Sleeping Well before Competition',
            ],
            SkillActivity::TOPIC_CULTURE_SOCIETY => [
                'Sharing Space in a Growing City', 'Protecting Local Heritage', 'Finding Belonging after Migration',
                'Improving Online Conversations', 'Understanding How Languages Change', 'Creating Public Art Together',
                'Taking Part in Local Decisions', 'Learning through Cultural Exchange',
                'Supporting an Ageing Population', 'Choosing Products More Ethically',
            ],
        ];
    }

    private static function people()
    {
        return ['Maya', 'Daniel', 'Sofia', 'Noah', 'Lina', 'Ethan', 'Amara', 'Leo', 'Nora', 'Sam'];
    }

    private static function places()
    {
        return [
            'the community library', 'the central bus station', 'the neighbourhood market',
            'the public health centre', 'the riverside school', 'the city technology hub',
            'the local sports hall', 'the history museum', 'the university workshop',
            'the town council room',
        ];
    }
}

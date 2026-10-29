<?php

namespace common\services;

use common\models\SkillActivity;
use RuntimeException;

/**
 * Builds the deterministic shared listening library used by every course.
 */
class ListeningActivityLibrary
{
    public const SOURCE = 'system-listening-library-v1';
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

    /**
     * @param string $topic
     * @param string $level
     * @param string $theme
     * @param int $index
     * @return array
     */
    private static function buildActivity($topic, $level, $theme, $index)
    {
        if ($level === 'A1') {
            $transcript = self::buildA1Transcript($theme, $index);
            $questions = self::buildElementaryQuestions($theme, $index, false);
            $focusWords = ['today', 'meet', 'plan', 'help', 'next'];
        } elseif ($level === 'A2') {
            $transcript = self::buildA2Transcript($theme, $index);
            $questions = self::buildElementaryQuestions($theme, $index, true);
            $focusWords = ['yesterday', 'discussed', 'decided', 'practical', 'improve'];
        } elseif ($level === 'B1') {
            $transcript = self::buildIntermediateTranscript($theme, $topic, $index, false);
            $questions = self::buildIntermediateQuestions($theme, $index);
            $focusWords = ['look into', 'carry out', 'work out', 'evidence', 'trade-off'];
        } elseif ($level === 'B2') {
            $transcript = self::buildIntermediateTranscript($theme, $topic, $index, true);
            $questions = self::buildIntermediateQuestions($theme, $index);
            $focusWords = ['look into', 'carry out', 'follow up', 'at first glance', 'trade-off'];
        } else {
            $transcript = self::buildAdvancedTranscript($theme, $topic, $index);
            $questions = self::buildAdvancedQuestions($theme);
            $focusWords = ['systemic', 'contingent', 'empirical', 'paradox', 'trajectory'];
        }

        list($minimum, $maximum) = self::wordRange($level);
        $wordCount = self::wordCount($transcript);
        if ($wordCount < $minimum || $wordCount > $maximum) {
            throw new RuntimeException(sprintf(
                'Listening library transcript "%s" (%s) has %d words; expected %d-%d.',
                $theme,
                $level,
                $wordCount,
                $minimum,
                $maximum
            ));
        }

        $speechRate = self::speechRate($level);
        $estimatedDuration = (int)ceil($wordCount / (130 * $speechRate) * 60);

        return [
            'skill' => SkillActivity::SKILL_LISTENING,
            'activity_type' => 'listen_and_choose',
            'level' => $level,
            'topic' => $topic,
            'content' => [
                'title' => $theme . ': ' . self::levelSubtitle($level, $index),
                'instruction' => self::instruction($level),
                'transcript' => $transcript,
                'speech_rate' => $speechRate,
                'focus_words' => $focusWords,
                'questions' => $questions,
                'word_count' => $wordCount,
                'estimated_duration_seconds' => $estimatedDuration,
                'difficulty_profile' => self::difficultyProfile($level),
            ],
        ];
    }

    /**
     * @return string[][]
     */
    private static function themes()
    {
        return [
            SkillActivity::TOPIC_DAILY_LIFE => [
                'Starting the Day Well',
                'Taking the Bus Across Town',
                'Shopping for the Week',
                'Sharing Household Jobs',
                'Planning a Family Meal',
                'Meeting a New Neighbour',
                'Managing Time After Work',
                'Saving Energy at Home',
                'Organising a Weekend Trip',
                'Using a Phone with Balance',
            ],
            SkillActivity::TOPIC_HEALTH_MEDICINE => [
                'Building Better Sleep Habits',
                'Choosing a Balanced Lunch',
                'Preparing for a Doctor Visit',
                'Talking About Mental Well-being',
                'Using Antibiotics Responsibly',
                'Receiving Care Online',
                'How Vaccines Protect a Community',
                'Creating Healthier City Streets',
                'Recovering After an Injury',
                'Staying Independent while Ageing',
            ],
            SkillActivity::TOPIC_SCIENCE_TECH => [
                'Producing Cleaner Energy',
                'Artificial Intelligence in Daily Life',
                'Preparing for a Space Mission',
                'Monitoring Wildlife with Technology',
                'Explaining Quantum Computers',
                'Keeping Personal Data Safe',
                'Discussing Genetic Engineering',
                'Working with Helpful Robots',
                'Reading a Climate Forecast',
                'Inventing Stronger Materials',
            ],
            SkillActivity::TOPIC_EDUCATION_CAREER => [
                'Learning a New Skill as an Adult',
                'Choosing Vocational Training',
                'Studying Effectively from Home',
                'Learning from a Mentor',
                'Preparing for a Career Change',
                'Working in a Mixed Team',
                'Improving Reading Skills',
                'Learning During an Internship',
                'Practising Critical Thinking',
                'Planning a Career with Automation',
            ],
            SkillActivity::TOPIC_SPORTS_LIFESTYLE => [
                'Learning through Team Sports',
                'Training Safely for a Long Run',
                'Using Yoga to Improve Balance',
                'Spending More Time Outdoors',
                'Recovering after Hard Training',
                'Opening Sport to Everyone',
                'Taking Regular Movement Breaks',
                'Travelling with Greater Care',
                'Understanding Competitive Gaming',
                'Sleeping Well before Competition',
            ],
            SkillActivity::TOPIC_CULTURE_SOCIETY => [
                'Sharing Space in a Growing City',
                'Protecting Local Heritage',
                'Finding Belonging after Migration',
                'Improving Online Conversations',
                'Understanding How Languages Change',
                'Creating Public Art Together',
                'Taking Part in Local Decisions',
                'Learning through Cultural Exchange',
                'Supporting an Ageing Population',
                'Choosing Products More Ethically',
            ],
        ];
    }

    private static function buildA1Transcript($theme, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];

        return 'Hello, my name is ' . $person . '. Today I am at ' . $place . '. '
            . 'Our small group is learning about ' . strtolower($theme) . '. '
            . 'We meet every Tuesday morning. First, we listen to a short talk. '
            . 'Then we write one simple idea on a card. We share our ideas and choose one action. '
            . 'The action is easy, so everyone can try it this week. '
            . 'I like the meetings because people speak clearly and help each other. '
            . 'Next Tuesday, we will talk about our results.';
    }

    private static function buildA2Transcript($theme, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];

        return 'Hello, this is ' . $person . ' with a short update from ' . $place . '. '
            . 'Yesterday, our local group met to learn about ' . strtolower($theme) . '. '
            . 'At the beginning, two people described a problem they had noticed during the week. '
            . 'The group asked simple questions and compared the two stories. '
            . 'After the discussion, we wrote three practical steps on a poster and chose the easiest one. '
            . 'Each person agreed to try that step before our next meeting. '
            . 'We also made a list of things that might make the plan difficult. '
            . 'The meeting lasted forty minutes, and everyone had time to speak. '
            . 'Before we left, we decided to meet again next Wednesday. '
            . 'We hope the small experiment will help us understand the subject and improve our plan.';
    }

    private static function buildIntermediateTranscript($theme, $topic, $index, $extended)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];
        $transcript = 'Welcome to our community report. Today, ' . $person . ' is describing a project at '
            . $place . ' about ' . strtolower($theme) . ', an issue connected with ' . strtolower($topic) . '. '
            . 'At first glance, the solution appeared obvious, but residents had different needs and could not agree on which change should come first. '
            . 'The team decided to look into the problem before making a promise. Members collected local stories, checked reliable sources, and observed everyday behaviour for two weeks. '
            . 'Their evidence showed that one popular explanation was incomplete. It also revealed a quieter problem that had received little attention. '
            . 'Instead of launching an expensive programme, the team carried out a small trial. They set a clear goal, invited volunteers, and recorded what happened each day. '
            . 'The trial brought about a useful improvement, although it also exposed a trade-off: a convenient change for one group created extra work for another. '
            . 'To work out a fairer approach, the organisers held an open meeting and adjusted two parts of the plan. '
            . 'The project did not solve everything overnight, but it was a step in the right direction. The team will follow up next month and compare the new results with its original evidence.';

        if ($extended) {
            $transcript .= ' The report also warned listeners not to confuse a short-term improvement with lasting success. '
                . 'People often change their behaviour when they know they are being observed, and outside events can influence the same measurements. '
                . 'For that reason, the organisers will repeat the trial in another neighbourhood before recommending a wider policy. '
                . 'They will publish both positive and negative findings, because trust depends on explaining uncertainty as clearly as achievement.';
        }

        return $transcript;
    }

    private static function buildAdvancedTranscript($theme, $topic, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];

        return 'In today’s analysis, ' . $person . ' examines ' . strtolower($theme) . ' through a case study based near '
            . $place . '. Although the subject belongs broadly to ' . strtolower($topic) . ', its consequences cannot be contained within a single institution or personal choice. '
            . 'The policy debate is often presented as a contest between individual responsibility and structural reform. That framing is tidy, but it is also misleading: it turns an interconnected system into two separate boxes and then asks the public to choose one. '
            . 'Researchers combined interviews, observational records, and comparative data from neighbouring districts. Several indicators moved together, yet the direction of causation remained uncertain. The evidence therefore functioned as a compass rather than a map. It ruled out some explanations and suggested a direction, but it could not prescribe every step. '
            . 'Supporters of an information campaign argued that better knowledge would help rational people alter their behaviour. The campaign did produce measurable gains. However, those gains were uneven because information could not remove differences in time, income, physical access, or authority. For some residents, the recommended choice was a door with no handle. '
            . 'A second group proposed changing infrastructure and institutional rules. Their approach promised broader reach, but it risked treating a diverse population as an abstract average. A standard solution might improve the headline figure while transferring hidden costs to people whose experiences were poorly represented in the dataset. '
            . 'The team consequently ran a limited pilot and published its assumptions in advance. Early results were encouraging, though one apparent success weakened after seasonal effects were considered. Rather than burying that complication, the researchers treated it as useful evidence and revised the intervention. '
            . 'A reasonable inference is that the strongest policy is neither purely personal nor purely structural. It creates supportive conditions while preserving room for adaptation and public feedback. This conclusion is less dramatic than a universal answer, but it is more intellectually honest. '
            . 'The case also exposes a wider paradox. Decision-makers are often rewarded for sounding certain precisely when responsible action requires them to acknowledge uncertainty. If uncertainty becomes an excuse for delay, vulnerable groups carry the cost. If confidence outruns evidence, the intervention may harden the very inequality it was designed to reduce. '
            . 'The most defensible trajectory is therefore iterative: act on the best available evidence, monitor who benefits and who pays, and remain willing to change course. In that model, revision is not a public failure. It is the mechanism through which a complex system learns.';
    }

    private static function buildElementaryQuestions($theme, $index, $past)
    {
        $people = self::people();
        $places = self::places();
        $person = $people[$index];
        $place = $places[$index];

        return [
            self::question(
                'q1',
                'Who is speaking?',
                [$person, $people[($index + 1) % 10], $people[($index + 2) % 10]],
                $person,
                'The speaker introduces ' . ($past ? 'the update' : 'themselves') . ' as ' . $person . '.'
            ),
            self::question(
                'q2',
                'Where did the group meet?',
                [$place, $places[($index + 1) % 10], $places[($index + 2) % 10]],
                $place,
                'The speaker says the report comes from ' . $place . '.'
            ),
            self::question(
                'q3',
                $past ? 'What did the group write on a poster?' : 'What is the group learning about?',
                $past
                    ? ['Three practical steps', 'A shopping list', 'Ten difficult rules']
                    : [$theme, 'Repairing a bicycle', 'Painting a bedroom'],
                $past ? 'Three practical steps' : $theme,
                $past
                    ? 'After the discussion, the group wrote three practical steps on a poster.'
                    : 'The speaker directly names ' . $theme . ' as the subject.'
            ),
        ];
    }

    private static function buildIntermediateQuestions($theme, $index)
    {
        return [
            self::question(
                'q1',
                'Why did the team investigate before proposing a solution?',
                ['Residents had different needs', 'The building was closed', 'They had already solved the problem', 'No evidence was available'],
                'Residents had different needs',
                'Residents disagreed about priorities, so the team first examined the problem.'
            ),
            self::question(
                'q2',
                'Which method was part of the investigation?',
                ['Collecting local stories', 'Selling tickets', 'Cancelling public meetings', 'Ignoring everyday behaviour'],
                'Collecting local stories',
                'The team collected stories, checked sources, and observed behaviour.'
            ),
            self::question(
                'q3',
                'What trade-off did the trial reveal?',
                ['One group’s convenience created work for another', 'The trial had no volunteers', 'Every result was negative', 'The subject changed completely'],
                'One group’s convenience created work for another',
                'The transcript explicitly contrasts convenience for one group with extra work for another.'
            ),
            self::question(
                'q4',
                'What will the team do next?',
                ['Follow up and compare results', 'End all research immediately', 'Hide the original evidence', 'Replace the topic with ' . self::people()[($index + 1) % 10]],
                'Follow up and compare results',
                'The closing sentence says the team will follow up and compare new results with its original evidence.'
            ),
        ];
    }

    private static function buildAdvancedQuestions($theme)
    {
        return [
            self::question(
                'q1',
                'What is the speaker’s central argument?',
                ['Personal and structural responses must interact', 'Information alone solves systemic problems', 'Research should stop when causation is uncertain', 'One standard policy always benefits everyone'],
                'Personal and structural responses must interact',
                'The speaker rejects the false choice between individual and structural action.'
            ),
            self::question(
                'q2',
                'What does “a compass rather than a map” imply about the evidence?',
                ['It guides decisions without determining every step', 'It is geographically inaccurate', 'It proves a single cause', 'It should be ignored by policymakers'],
                'It guides decisions without determining every step',
                'The metaphor distinguishes directional evidence from a complete prescription.'
            ),
            self::question(
                'q3',
                'Why were the information campaign’s gains uneven?',
                ['Knowledge could not remove unequal resources and access', 'Residents refused to hear any information', 'The campaign discussed a different topic', 'Researchers used no comparative data'],
                'Knowledge could not remove unequal resources and access',
                'The speaker lists time, income, access, and authority as constraints.'
            ),
            self::question(
                'q4',
                'What can be inferred from the revised pilot?',
                ['Transparent revision strengthens responsible inquiry', 'Seasonal effects make all research useless', 'Negative findings must remain private', 'The original intervention was perfectly designed'],
                'Transparent revision strengthens responsible inquiry',
                'The team disclosed a complication and used it to improve the intervention.'
            ),
            self::question(
                'q5',
                'Which statement best reflects the speaker’s attitude toward ' . $theme . '?',
                ['Cautiously pragmatic', 'Completely dismissive', 'Uncritically enthusiastic', 'Indifferent to consequences'],
                'Cautiously pragmatic',
                'The speaker supports action while insisting on monitoring, uncertainty, and adaptation.'
            ),
        ];
    }

    private static function question($id, $prompt, array $options, $answer, $explanation)
    {
        return [
            'id' => $id,
            'prompt' => $prompt,
            'options' => array_values($options),
            'answer' => $answer,
            'explanation' => $explanation,
        ];
    }

    private static function wordRange($level)
    {
        $ranges = [
            'A1' => [60, 100],
            'A2' => [100, 145],
            'B1' => [170, 230],
            'B2' => [230, 310],
            'C1' => [340, 450],
            'C2' => [340, 480],
        ];

        return $ranges[$level];
    }

    private static function speechRate($level)
    {
        return [
            'A1' => 0.75,
            'A2' => 0.75,
            'B1' => 1.0,
            'B2' => 1.0,
            'C1' => 1.25,
            'C2' => 1.35,
        ][$level];
    }

    private static function instruction($level)
    {
        if (in_array($level, ['A1', 'A2'], true)) {
            return 'Listen for names, places, actions, and other directly stated details. Then choose the best answer.';
        }
        if (in_array($level, ['B1', 'B2'], true)) {
            return 'Listen for the main idea, supporting evidence, phrasal verbs, and the speaker’s conclusion.';
        }

        return 'Listen critically for argument structure, figurative language, qualifications, and implied conclusions.';
    }

    private static function difficultyProfile($level)
    {
        if ($level === 'A1') {
            return 'Short literal statements, familiar vocabulary, clear sequence, and a deliberately slow speaking rate.';
        }
        if ($level === 'A2') {
            return 'A connected past-tense report with direct details, common transitions, and a slow speaking rate.';
        }
        if ($level === 'B1') {
            return 'A natural report with compound sentences, common phrasal verbs, and explicit cause and effect.';
        }
        if ($level === 'B2') {
            return 'An extended report with complex sentences, idiomatic phrasing, qualifications, and competing explanations.';
        }

        return 'An academic monologue with dense argumentation, figurative language, uncertainty, counterarguments, and inference.';
    }

    private static function levelSubtitle($level, $index)
    {
        $formats = [
            'A1' => ['A Clear Introduction', 'A Simple Community Talk'],
            'A2' => ['A Short Local Update', 'A Practical Group Report'],
            'B1' => ['A Community Report', 'Evidence from a Small Trial'],
            'B2' => ['An Extended Field Report', 'Evaluating a Local Experiment'],
            'C1' => ['A Critical Audio Essay', 'Evidence, Systems, and Adaptation'],
            'C2' => ['A Mastery-Level Audio Analysis', 'Synthesising Complex Evidence'],
        ];

        return $formats[$level][$index % 2];
    }

    private static function people()
    {
        return ['Maya', 'Daniel', 'Sofia', 'Noah', 'Lina', 'Ethan', 'Amara', 'Leo', 'Nora', 'Sam'];
    }

    private static function places()
    {
        return [
            'the community library',
            'the central bus station',
            'the neighbourhood market',
            'the public health centre',
            'the riverside school',
            'the city technology hub',
            'the local sports hall',
            'the history museum',
            'the university workshop',
            'the town council room',
        ];
    }
}

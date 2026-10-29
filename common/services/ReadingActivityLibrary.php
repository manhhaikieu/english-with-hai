<?php

namespace common\services;

use common\models\SkillActivity;
use RuntimeException;

/**
 * Builds the deterministic shared reading library used by every course.
 */
class ReadingActivityLibrary
{
    public const SOURCE                     = 'system-reading-library-v1';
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
     * @param string $topic
     * @param string $level
     * @param string $theme
     * @param int    $index
     * @return array
     */
    private static function buildActivity($topic, $level, $theme, $index)
    {
        if (in_array($level, ['A1', 'A2'], true)) {
            $passage    = self::buildElementaryPassage($theme, $topic, $level, $index);
            $questions  = self::buildElementaryQuestions($theme, $topic, $index);
            $focusWords = ['community', 'plan', 'change', 'help', 'result', 'daily'];
        } elseif (in_array($level, ['B1', 'B2'], true)) {
            $passage    = self::buildIntermediatePassage($theme, $topic, $level, $index);
            $questions  = self::buildIntermediateQuestions($theme, $topic, $index);
            $focusWords = [
                'evidence',
                'cooperation',
                'carry out',
                'look into',
                'bring about',
                'a step in the right direction',
                'challenge',
                'evaluate',
            ];
        } else {
            $passage    = self::buildAdvancedPassage($theme, $topic, $index);
            $questions  = self::buildAdvancedQuestions($theme, $topic, $index);
            $focusWords = [
                'paradigm',
                'nuance',
                'systemic',
                'counterargument',
                'inference',
                'equilibrium',
                'catalyst',
                'contingent',
                'empirical',
                'trajectory',
            ];
        }

        [$minimum, $maximum] = self::wordRange($level);
        $wordCount = self::wordCount($passage);
        if ($wordCount < $minimum || $wordCount > $maximum) {
            throw new RuntimeException(sprintf(
                'Reading library passage "%s" (%s) has %d words; expected %d-%d.',
                $theme,
                $level,
                $wordCount,
                $minimum,
                $maximum
            ));
        }

        return [
            'skill'         => SkillActivity::SKILL_READING,
            'activity_type' => 'multiple_choice',
            'level'         => $level,
            'topic'         => $topic,
            'content'       => [
                'title'              => $theme . ': ' . self::levelSubtitle($level, $index),
                'instruction'        => self::instruction($level),
                'passage'            => $passage,
                'focus_words'        => $focusWords,
                'questions'          => $questions,
                'word_count'         => $wordCount,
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
            SkillActivity::TOPIC_DAILY_LIFE       => [
                'A Calm Morning Routine',
                'Using Public Transportation',
                'Planning the Weekly Grocery Shop',
                'Managing a Household Budget',
                'Neighbours Helping Neighbours',
                'The Value of Family Meals',
                'Making Time for Important Tasks',
                'Creating a Sustainable Home',
                'Planning a Meaningful Weekend',
                'Building Healthy Digital Habits',
            ],
            SkillActivity::TOPIC_HEALTH_MEDICINE  => [
                'Why Sleep Matters',
                'Building a Balanced Diet',
                'The Role of Preventive Care',
                'Understanding Mental Well-being',
                'The Challenge of Antibiotic Resistance',
                'How Telemedicine Changes Care',
                'Why Vaccination Protects Communities',
                'Public Health in Growing Cities',
                'Recovery and Rehabilitation',
                'Healthy Ageing and Independence',
            ],
            SkillActivity::TOPIC_SCIENCE_TECH     => [
                'The Future of Renewable Energy',
                'Artificial Intelligence in Daily Decisions',
                'New Questions in Space Exploration',
                'Technology for Biodiversity Monitoring',
                'The Promise of Quantum Computing',
                'Cybersecurity and Public Trust',
                'Debates in Genetic Engineering',
                'Robots Working Alongside People',
                'How Climate Models Guide Decisions',
                'Designing the Materials of Tomorrow',
            ],
            SkillActivity::TOPIC_EDUCATION_CAREER => [
                'Learning Throughout Adult Life',
                'The New Value of Vocational Training',
                'Making Remote Learning Effective',
                'Mentorship at School and Work',
                'Preparing for a Career Transition',
                'Teamwork Across Different Professions',
                'Literacy as a Foundation for Opportunity',
                'What Students Learn from Internships',
                'Teaching Critical Thinking',
                'Careers in an Automated Workplace',
            ],
            SkillActivity::TOPIC_SPORTS_LIFESTYLE => [
                'What Team Sports Teach Us',
                'Training for Endurance Safely',
                'Yoga, Balance, and Attention',
                'The Benefits of Outdoor Recreation',
                'Why Athletes Need Recovery',
                'Community Sports for Everyone',
                'Reducing Sedentary Habits',
                'Travelling with Greater Awareness',
                'The Growth of Competitive Gaming',
                'Sleep and Athletic Performance',
            ],
            SkillActivity::TOPIC_CULTURE_SOCIETY  => [
                'Urbanization and Shared Space',
                'Protecting Cultural Heritage',
                'Migration and a Sense of Belonging',
                'Social Media and Public Conversation',
                'How Living Languages Change',
                'Public Art and Community Identity',
                'Why Civic Participation Matters',
                'Learning through Cultural Exchange',
                'Ageing Populations and Social Change',
                'The Social Meaning of Ethical Consumption',
            ],
        ];
    }

    /**
     * @param $theme
     * @param $topic
     * @param $level
     * @param $index
     * @return string
     */
    private static function buildElementaryPassage($theme, $topic, $level, $index)
    {
        $place  = self::places()[$index];
        $person = self::people()[$index];
        $time   = $level === 'A1' ? 'Every week' : 'Last month';
        $verbs  = $level === 'A1'
            ? ['meets', 'talks', 'writes', 'shares', 'checks', 'helps']
            : ['met', 'talked', 'wrote', 'shared', 'checked', 'helped'];

        $sentences = [
            $theme . ' is an important part of ' . strtolower($topic) . '.',
            $time . ', ' . $person . ' ' . $verbs[0] . ' a small group at ' . $place . '.',
            'The group wants to understand the subject in a clear and practical way.',
            'First, everyone ' . $verbs[1] . ' about a simple problem they can see.',
            'Then they ' . $verbs[2] . ' their ideas on a large sheet of paper.',
            'They do not use difficult words or expensive tools.',
            'Instead, they ' . $verbs[3] . ' facts, personal stories, and useful examples.',
            'One member asks questions, and another member records the answers.',
            'The group also ' . $verbs[4] . ' which actions are easy to do each day.',
            'After the meeting, each person tries one small action at home or at work.',
            'A week later, they meet again and discuss what happened.',
            'Some actions worked well, but others needed more time.',
            'Nobody felt bad about a small mistake.',
            'They learned that patient practice can create a good result.',
            'The project ' . $verbs[5] . ' people understand the issue more clearly.',
            'It also made the group feel more confident and connected.',
            'Now they plan to invite more people to the next meeting.',
        ];

        return implode(' ', $sentences);
    }

    /**
     * @param $theme
     * @param $topic
     * @param $level
     * @param $index
     * @return string
     */
    private static function buildIntermediatePassage($theme, $topic, $level, $index)
    {
        $place      = self::places()[$index];
        $person     = self::people()[$index];
        $paragraphs = [
            $theme . ' has become a significant question within ' . strtolower($topic)
            . ', because decisions that appear personal often produce effects across an entire community. '
            . $person . ' first noticed this connection while working with residents near ' . $place
            . '. Although people agreed that improvement was necessary, they disagreed about which change should come first and who should take responsibility.',
            'The group decided to look into the issue before proposing a solution, so members gathered local stories, compared reliable sources, and recorded patterns over several weeks. '
            . 'Some early claims turned out to be exaggerated, while several quiet problems were more serious than expected. '
            . 'Because the evidence challenged their assumptions, the volunteers had to put aside quick judgments and listen to people whose experiences were different from their own.',
            'After reviewing the information, they carried out a small pilot project rather than attempting a dramatic reform. '
            . 'The plan combined individual action with support from local organisations, and it included clear measures of progress. '
            . 'This approach was not a magic answer, but it was a step in the right direction: participants could test an idea, identify weaknesses, and adjust the next stage without wasting limited resources.',
            'The pilot brought about several useful changes, yet it also revealed a difficult trade-off. '
            . 'A solution that was convenient for one group sometimes placed extra pressure on another, which meant that success could not be measured by a single number. '
            . 'The organisers therefore held open meetings, and they worked out compromises whenever the original rules created an unfair result.',
            'By the end of the project, people understood ' . strtolower($theme)
            . ' more clearly and felt more confident about discussing it. '
            . 'They had not solved every problem, but they had learned how compound causes can interact and why complex decisions require both evidence and empathy. '
            . 'Most importantly, cooperation became a practical habit instead of an attractive slogan.',
            'The experience suggests that lasting progress rarely arrives overnight. '
            . 'When communities check facts, bring different voices together, and follow up on results, they are more likely to choose actions that remain useful after public attention moves on. '
            . 'In that sense, the group’s modest experiment offers a wider lesson for anyone trying to turn concern into responsible change.',
        ];

        if ($level === 'B2') {
            $paragraphs[] = 'A further complication is that people interpret risk through culture and previous experience, even when they are looking at the same evidence. '
                            . 'Consequently, effective communication must explain uncertainty without hiding it, while leaders must be willing to revise a popular plan if later results do not support it.';
        }

        return implode("\n\n", $paragraphs);
    }

    /**
     * @param $theme
     * @param $topic
     * @param $index
     * @return mixed|string
     */
    private static function buildAdvancedPassage($theme, $topic, $index)
    {
        $place      = self::places()[$index];
        $person     = self::people()[$index];
        $paragraphs = [
            'Discussions of ' . strtolower($theme) . ' often begin with a deceptively simple question: what should change? '
            . 'Yet within the broader field of ' . strtolower($topic) . ', the object of reform is rarely a single behaviour or institution. '
            . 'It is a network of incentives, historical assumptions, and unequal capacities. '
            . 'Treating that network as if it were a loose collection of isolated choices is like repairing a bridge by polishing its signposts; the visible surface improves while the load-bearing structure remains unexamined.',
            $person . ', working with researchers and residents near ' . $place . ', approached the issue as a case study in systemic adaptation. '
            . 'The team combined interviews, observational records, and comparative evidence, but it resisted the temptation to present correlation as causation. '
            . 'Several indicators moved together, although the direction of influence remained ambiguous. '
            . 'That ambiguity was not a flaw to be concealed; it was a reminder that empirical inquiry functions as a compass rather than a map, indicating plausible directions without dictating every step of the journey.',
            'One interpretation emphasised individual responsibility. '
            . 'According to this view, better information would allow rational actors to modify their conduct, gradually producing an improved collective outcome. '
            . 'The argument has intuitive appeal, and targeted education did generate measurable benefits. '
            . 'Nevertheless, the gains were distributed unevenly because knowledge could not compensate for differences in time, money, authority, or physical access. '
            . 'A technically sound recommendation became, for some participants, a door with no handle.',
            'A competing interpretation focused on institutions and infrastructure. '
            . 'Its advocates argued that environments silently script behaviour by making certain choices effortless and others costly. '
            . 'Their proposals promised broader reach, but they also risked reducing diverse communities to abstract averages. '
            . 'When policy is designed exclusively from aggregate data, unusual needs can disappear in the statistical margins, and the people most affected may be invited to comment only after the essential decisions have already hardened.',
            'The project therefore adopted a layered strategy. '
            . 'It paired accessible guidance with modest structural reforms, established feedback channels, and defined review dates before implementation began. '
            . 'This architecture did more than divide responsibility; it created opportunities for correction. '
            . 'If an intervention produced an unintended burden, the team could trace where the burden emerged and revise the relevant mechanism rather than abandoning the entire programme.',
            'Results after the first cycle were promising but contingent. '
            . 'Participation increased, several disparities narrowed, and public discussion became more precise. '
            . 'At the same time, one apparent success depended heavily on temporary funding, while another reflected a seasonal change rather than the intervention itself. '
            . 'The distinction matters because a short-lived improvement can cast a long shadow: once celebrated as proof, it may discourage the harder work of evaluating durability.',
            'The case also illuminates the politics of language. '
            . 'Terms such as efficiency, innovation, freedom, and fairness sound universally desirable, yet each term can carry conflicting assumptions. '
            . 'For one stakeholder, efficiency meant reducing delay; for another, it meant preventing waste; for a third, it meant ensuring that scarce support reached those facing the greatest barriers. '
            . 'Consensus became possible only when participants translated these broad ideals into observable conditions.',
            'An inference follows from the evidence: effective responses to ' . strtolower($theme)
            . ' are neither purely personal nor entirely institutional. '
            . 'They emerge from an equilibrium in which individuals can act, organisations can learn, and authorities remain accountable for the conditions they create. '
            . 'This equilibrium is dynamic rather than fixed. '
            . 'As technology, demographics, and expectations evolve, yesterday’s solution may become tomorrow’s constraint.',
            'The broader lesson is methodological as much as practical. '
            . 'Complex problems demand patience with uncertainty, attention to counterarguments, and mechanisms that expose failure early. '
            . 'Evidence should guide judgment without pretending to eliminate values, while figurative visions of progress must be tested against ordinary experience. '
            . 'A responsible policy is not a monument carved once in stone; it is a living draft, strengthened whenever communities compare intention with consequence and revise their course.',
        ];

        return self::padAdvancedPassage(implode("\n\n", $paragraphs), $theme, $index);
    }

    /**
     * @param $passage
     * @param $theme
     * @param $index
     * @return mixed|string
     */
    private static function padAdvancedPassage($passage, $theme, $index)
    {
        $padding = [
            'A longitudinal review would also help distinguish genuine transformation from temporary compliance, because behaviour observed during a highly visible pilot may change once monitoring becomes less intense.',
            'Comparative cases should be interpreted carefully: an intervention that succeeds in one setting may depend on relationships, resources, or legal powers that are absent elsewhere.',
            'Researchers must therefore describe not only what worked but also the conditions that made success possible, including the voices that were missing from the original evidence.',
            'These cautions do not justify inaction; rather, they turn uncertainty from a barrier into a disciplined reason for testing, learning, and revising decisions.',
            'In practice, transparent evaluation can deepen trust because it shows that institutions are prepared to acknowledge limits instead of defending every initial choice.',
        ];
        $cursor  = $index;
        while (self::wordCount($passage) < 640) {
            $passage .= ' ' . $padding[$cursor % count($padding)];
            $cursor++;
        }

        return $passage;
    }

    /**
     * @param $theme
     * @param $topic
     * @param $index
     * @return array
     */
    private static function buildElementaryQuestions($theme, $topic, $index)
    {
        return [
            self::question('q1', 'What is the passage mainly about?', [
                $theme,
                'A difficult international journey',
                'The result of a professional sports match',
            ], $theme, 'The title and every example focus on ' . $theme . '.'),
            self::question('q2', 'What did the group do first?', [
                'They talked about a simple problem.',
                'They bought expensive equipment.',
                'They cancelled the meeting.',
            ], 'They talked about a simple problem.',
                'The passage states that the group first discussed a simple problem they could see.'),
            self::question('q3', 'How did the project affect the group?', [
                'It made them more confident and connected.',
                'It made them stop working together.',
                'It forced everyone to move away.',
            ], 'It made them more confident and connected.',
                'The final sentences describe greater confidence and connection.'),
        ];
    }

    /**
     * @param $theme
     * @param $topic
     * @param $index
     * @return array
     */
    private static function buildIntermediateQuestions($theme, $topic, $index)
    {
        return [
            self::question('q1', 'What is the central idea of the passage?', [
                'Responsible change requires evidence, cooperation, and revision.',
                'Every community problem has one quick solution.',
                'Individual stories should replace reliable evidence.',
                'Public projects should avoid measuring results.',
            ], 'Responsible change requires evidence, cooperation, and revision.',
                'The passage repeatedly connects evidence, shared work, testing, and adjustment.'),
            self::question('q2', 'Why did the group carry out a pilot project?', [
                'To test an idea and improve it before a larger change.',
                'To avoid speaking with local residents.',
                'To prove that the first proposal was perfect.',
                'To spend all available resources immediately.',
            ], 'To test an idea and improve it before a larger change.',
                'The pilot allowed the group to identify weaknesses and adjust the next stage.'),
            self::question('q3', 'What does “a step in the right direction” mean here?', [
                'A useful improvement, although not a complete solution.',
                'A literal walk toward the meeting place.',
                'A decision to end the project at once.',
                'An action that made the problem worse.',
            ], 'A useful improvement, although not a complete solution.',
                'The idiom describes progress that is valuable but incomplete.'),
            self::question('q4', 'What can be inferred about successful cooperation?', [
                'It includes listening to different experiences and checking outcomes.',
                'It requires everyone to agree before evidence is collected.',
                'It works only when one leader makes every decision.',
                'It removes all trade-offs from complex decisions.',
            ], 'It includes listening to different experiences and checking outcomes.',
                'The group improved its plan by including varied voices and reviewing results.'),
        ];
    }

    /**
     * @param $theme
     * @param $topic
     * @param $index
     * @return array
     */
    private static function buildAdvancedQuestions($theme, $topic, $index)
    {
        return [
            self::question('q1', 'Which statement best expresses the author’s main argument?', [
                'Complex reform should combine evidence, participation, structural change, and revision.',
                'Individual responsibility is the only legitimate basis for reform.',
                'Aggregate statistics make community participation unnecessary.',
                'Uncertainty prevents responsible institutions from taking action.',
            ], 'Complex reform should combine evidence, participation, structural change, and revision.',
                'The author rejects single-cause answers and supports a layered, adaptive approach.'),
            self::question('q2', 'What is implied by calling evidence “a compass rather than a map”?', [
                'Evidence guides judgment but cannot prescribe every decision.',
                'Evidence is useful only for geographical research.',
                'Reliable data always produces one unavoidable policy.',
                'Researchers should replace evidence with intuition.',
            ], 'Evidence guides judgment but cannot prescribe every decision.',
                'The metaphor distinguishes informed direction from a complete set of instructions.'),
            self::question('q3', 'Why does the author mention a “door with no handle”?', [
                'To show that advice may be inaccessible despite appearing available.',
                'To argue that buildings require better physical security.',
                'To suggest that participants refused all useful information.',
                'To praise a particularly creative architectural design.',
            ], 'To show that advice may be inaccessible despite appearing available.',
                'The image represents recommendations that people lack the resources or power to use.'),
            self::question('q4', 'Which description best matches the author’s attitude?', [
                'Analytical and cautiously constructive.',
                'Entirely dismissive of institutional reform.',
                'Uncritically enthusiastic about every pilot result.',
                'Nostalgic and opposed to empirical research.',
            ], 'Analytical and cautiously constructive.',
                'The author recognises progress while examining limitations, trade-offs, and uncertainty.'),
            self::question('q5', 'What broader inference follows from the final paragraph?', [
                'Good policy remains open to correction when consequences differ from intentions.',
                'A successful policy should never change after adoption.',
                'Figurative language is more reliable than ordinary experience.',
                'Counterarguments weaken every attempt at collective action.',
            ], 'Good policy remains open to correction when consequences differ from intentions.',
                'The “living draft” metaphor presents revision as a core feature of responsible policy.'),
        ];
    }

    /**
     * @param       $id
     * @param       $prompt
     * @param array $options
     * @param       $answer
     * @param       $explanation
     * @return array
     */
    private static function question($id, $prompt, array $options, $answer, $explanation)
    {
        return [
            'id'          => $id,
            'prompt'      => $prompt,
            'options'     => $options,
            'answer'      => $answer,
            'explanation' => $explanation,
        ];
    }

    /**
     * @param $level
     * @return string
     */
    private static function instruction($level)
    {
        if (in_array($level, ['A1', 'A2'], true)) {
            return 'Read for literal meaning and identify clearly stated details.';
        }
        if (in_array($level, ['B1', 'B2'], true)) {
            return 'Follow compound and complex sentences, then interpret idioms and phrasal verbs in context.';
        }

        return 'Analyse the academic argument, figurative language, and implied conclusions.';
    }

    /**
     * @param $level
     * @return string
     */
    private static function difficultyProfile($level)
    {
        if (in_array($level, ['A1', 'A2'], true)) {
            return 'literal meaning; present simple and past simple; 100-200 words';
        }
        if (in_array($level, ['B1', 'B2'], true)) {
            return 'compound and complex sentences; idioms and phrasal verbs; 300-500 words';
        }

        return 'academic register; figurative language; high-inference comprehension; 600-850 words';
    }

    /**
     * @param $level
     * @param $index
     * @return string
     */
    private static function levelSubtitle($level, $index)
    {
        $subtitles = [
            'A1' => 'A Clear Introduction',
            'A2' => 'A Practical Community Story',
            'B1' => 'From Concern to Action',
            'B2' => 'Evidence, Trade-offs, and Change',
            'C1' => 'A Critical and Systemic Analysis',
            'C2' => 'A Mastery-Level Critical Synthesis',
        ];

        return $subtitles[$level] . ' ' . ($index + 1);
    }

    /**
     * @param $level
     * @return int[]
     */
    private static function wordRange($level)
    {
        if (in_array($level, ['A1', 'A2'], true)) {
            return [100, 200];
        }
        if (in_array($level, ['B1', 'B2'], true)) {
            return [300, 500];
        }

        return [600, 850];
    }

    /**
     * @param $text
     * @return int
     */
    public static function wordCount($text)
    {
        $words = preg_split('/\s+/u', trim((string)$text), -1, PREG_SPLIT_NO_EMPTY);
        return count($words ?: []);
    }

    /**
     * @return string[]
     */
    private static function places()
    {
        return [
            'the local library',
            'a neighbourhood centre',
            'a small clinic',
            'a city school',
            'the public park',
            'a community workshop',
            'a town hall',
            'a family business',
            'a youth club',
            'a regional research centre',
        ];
    }

    /**
     * @return string[]
     */
    private static function people()
    {
        return ['Mia', 'Noah', 'Linh', 'Daniel', 'Sofia', 'Minh', 'Amira', 'Leo', 'Hana', 'Ethan'];
    }
}

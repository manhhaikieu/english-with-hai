<?php

namespace common\services;

use common\models\SkillActivity;
use RuntimeException;

/**
 * Builds the deterministic shared writing library used by every course.
 */
class WritingActivityLibrary
{
    public const SOURCE = 'system-writing-library-v1';
    public const ACTIVITIES_PER_TOPIC_LEVEL = 10;
    public const ACTIVITIES_PER_MODE = 5;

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
     * @param array $theme
     * @param int $index
     * @return array
     */
    private static function buildActivity($topic, $level, array $theme, $index)
    {
        $isSentence = $index % 2 === 0;
        $activityType = $isSentence
            ? SkillActivity::TYPE_WRITING_SENTENCE
            : SkillActivity::TYPE_WRITING_PARAGRAPH;
        $content = $isSentence
            ? self::buildSentenceContent($theme, $level, $index)
            : self::buildParagraphContent($theme, $level, $index);

        $content['title'] = $theme['en'] . ': ' . self::levelSubtitle($level, $isSentence);
        $content['difficulty_profile'] = self::difficultyProfile($level, $isSentence);

        return [
            'skill' => SkillActivity::SKILL_WRITING,
            'activity_type' => $activityType,
            'level' => $level,
            'topic' => $topic,
            'content' => $content,
        ];
    }

    private static function buildSentenceContent(array $theme, $level, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];
        $placeVi = self::placesVi()[$index];

        if ($level === 'A1') {
            $source = $person . ' học về ' . $theme['vi'] . ' tại ' . $placeVi . ' mỗi tuần.';
            $reference = $person . ' studies ' . strtolower($theme['en']) . ' at ' . $place . ' every week.';
            $focusWords = ['studies', 'at', 'every week'];
        } elseif ($level === 'A2') {
            $source = 'Tháng trước, ' . $person . ' đã tham gia một buổi học tại ' . $placeVi
                . ' vì muốn hiểu rõ hơn về ' . $theme['vi'] . '.';
            $reference = 'Last month, ' . $person . ' joined a workshop at ' . $place
                . ' because ' . self::pronoun($person) . ' wanted to understand '
                . strtolower($theme['en']) . ' better.';
            $focusWords = ['last month', 'joined', 'because', 'wanted to'];
        } elseif ($level === 'B1') {
            $source = 'Mặc dù lúc đầu chủ đề ' . $theme['vi'] . ' có vẻ khó, ' . $person
                . ' đã làm việc với một nhóm tại ' . $placeVi . ' và họ tìm ra một cách thực tế để giải thích nó.';
            $reference = 'Although ' . strtolower($theme['en']) . ' seemed difficult at first, '
                . $person . ' worked with a group at ' . $place
                . ', and they found a practical way to explain it.';
            $focusWords = ['although', 'at first', 'worked with', 'practical'];
        } elseif ($level === 'B2') {
            $source = 'Sau khi tìm hiểu kỹ về ' . $theme['vi'] . ', nhóm của ' . $person
                . ' đã tiến hành một thử nghiệm nhỏ tại ' . $placeVi
                . '; tuy nhiên, họ vẫn điều chỉnh kế hoạch khi bằng chứng mới xuất hiện.';
            $reference = 'After looking into ' . strtolower($theme['en']) . ', ' . $person
                . '’s team carried out a small trial at ' . $place
                . '; nevertheless, they adjusted the plan when new evidence emerged.';
            $focusWords = ['looking into', 'carried out', 'nevertheless', 'evidence'];
        } else {
            $source = 'Nếu các nhà lãnh đạo địa phương xem nhẹ ' . $theme['vi']
                . ' như một mối quan tâm nhất thời, họ có thể đã bỏ qua những bất bình đẳng mang tính hệ thống; thay vào đó, nghiên cứu do '
                . $person . ' thực hiện tại ' . $placeVi . ' đã khiến họ phải đánh giá lại các giả định ban đầu.';
            $reference = 'Had local leaders dismissed ' . strtolower($theme['en'])
                . ' as a passing concern, they might have overlooked systemic inequalities; instead, research led by '
                . $person . ' at ' . $place . ' compelled them to reassess their initial assumptions.';
            $focusWords = ['had', 'dismissed', 'systemic', 'compelled', 'reassess'];
        }

        if (self::wordCount($reference) > SkillActivity::WRITING_SENTENCE_WORD_LIMIT_MAX) {
            throw new RuntimeException('Writing sentence reference exceeds the supported word limit.');
        }

        return [
            'instruction' => 'Dịch câu tiếng Việt sau sang tiếng Anh, sử dụng cấu trúc phù hợp với cấp độ.',
            'source_text' => $source,
            'prompt' => $source,
            'focus_words' => $focusWords,
            'reference_answer' => $reference,
            'word_limit_max' => SkillActivity::WRITING_SENTENCE_WORD_LIMIT_MAX,
            'reference_word_count' => self::wordCount($reference),
        ];
    }

    private static function buildParagraphContent(array $theme, $level, $index)
    {
        $person = self::people()[$index];
        $place = self::places()[$index];
        list($minimum, $maximum) = SkillActivity::getWritingParagraphLimits($level);

        if ($level === 'A1') {
            $prompt = 'Write a short paragraph about ' . strtolower($theme['en'])
                . '. Say where people learn about it and why it is useful.';
            $reference = $theme['en'] . ' is important in our community. Every week, ' . $person
                . ' meets a small group at ' . $place
                . '. They learn one useful idea and try it in daily life. '
                . $person . ' likes the project because everyone can help and see a clear result.';
            $focusWords = ['important', 'every week', 'useful', 'because'];
        } elseif ($level === 'A2') {
            $prompt = 'Write a paragraph about a recent group activity connected with '
                . strtolower($theme['en']) . '. Describe what happened and what the group will do next.';
            $reference = 'Last month, ' . $person . ' joined a community activity at ' . $place
                . ' to learn about ' . strtolower($theme['en']) . '. First, the group listened to two short stories and asked questions. '
                . 'Then, they wrote several useful ideas on a poster and chose one action to try. '
                . 'The activity was simple, but it helped everyone understand the subject better. '
                . 'Next month, the group will meet again and discuss the results.';
            $focusWords = ['last month', 'first', 'then', 'will meet'];
        } elseif ($level === 'B1') {
            $prompt = 'Write a well-organised paragraph about ' . strtolower($theme['en'])
                . '. Explain a problem, describe a practical response, and give your opinion.';
            $reference = $theme['en'] . ' has become an important issue in our community. '
                . 'When ' . $person . ' discussed it with residents at ' . $place
                . ', people agreed that change was needed, but they had different priorities. '
                . 'The group therefore looked into the problem, checked reliable information, and carried out a small trial. '
                . 'Although the first plan did not work perfectly, it revealed which actions were practical and which created extra difficulties. '
                . 'In my view, this careful approach was a step in the right direction because it combined evidence with local experience. '
                . 'The organisers should now follow up on the results before expanding the project.';
            $focusWords = ['therefore', 'looked into', 'although', 'in my view', 'follow up'];
        } elseif ($level === 'B2') {
            $prompt = 'Write a balanced paragraph about ' . strtolower($theme['en'])
                . '. Evaluate two perspectives, acknowledge a trade-off, and propose a justified next step.';
            $reference = 'Debates about ' . strtolower($theme['en'])
                . ' often divide people into two groups. One side argues that individuals should change their behaviour after receiving better information, while the other believes that institutions must redesign the systems that shape everyday choices. '
                . 'During a project at ' . $place . ', ' . $person
                . ' found evidence supporting both views. Education helped motivated residents, yet it had less effect on people who lacked time, money, or access. '
                . 'Structural changes reached more participants, but a standard solution sometimes ignored local circumstances. '
                . 'Consequently, the most convincing response is a combined one: improve the surrounding conditions while giving communities room to adapt the programme. '
                . 'This compromise may be slower to organise, but it is more likely to produce fair and lasting progress.';
            $focusWords = ['while', 'yet', 'consequently', 'trade-off', 'lasting'];
        } else {
            $prompt = 'Write an academic paragraph about ' . strtolower($theme['en'])
                . '. Develop a nuanced argument, address a counterargument, and draw a defensible conclusion from limited evidence.';
            $reference = 'The discussion surrounding ' . strtolower($theme['en'])
                . ' is frequently reduced to a contest between personal responsibility and institutional reform, yet this opposition obscures the way the two forces interact. '
                . 'Evidence gathered by ' . $person . ' at ' . $place
                . ' suggests that information can alter behaviour, but its influence remains contingent on unequal access to time, money, authority, and supportive infrastructure. '
                . 'Critics might respond that structural intervention is therefore the only equitable solution. However, policies designed around population averages can silence local knowledge and transfer hidden costs to poorly represented groups. '
                . 'The more defensible approach is iterative rather than absolute: institutions should improve the conditions in which decisions are made, communities should retain meaningful opportunities to adapt those measures, and researchers should publish uncertainty instead of treating revision as failure. '
                . 'Such a strategy offers no dramatic final answer. Nevertheless, by combining empirical discipline with public accountability, it is more likely to produce durable progress than either individual instruction or top-down reform pursued in isolation.';
            $focusWords = ['contingent', 'however', 'iterative', 'empirical', 'accountability'];
        }

        $wordCount = self::wordCount($reference);
        if ($wordCount < $minimum || $wordCount > $maximum) {
            throw new RuntimeException(sprintf(
                'Writing paragraph reference "%s" (%s) has %d words; expected %d-%d.',
                $theme['en'],
                $level,
                $wordCount,
                $minimum,
                $maximum
            ));
        }

        return [
            'instruction' => 'Viết một đoạn văn tiếng Anh theo yêu cầu và giới hạn từ cho sẵn.',
            'prompt' => $prompt,
            'focus_words' => $focusWords,
            'reference_answer' => $reference,
            'word_limit_min' => $minimum,
            'word_limit_max' => $maximum,
            'reference_word_count' => $wordCount,
        ];
    }

    /**
     * @return array[][]
     */
    private static function themes()
    {
        return [
            SkillActivity::TOPIC_DAILY_LIFE => [
                ['en' => 'Starting the Day Well', 'vi' => 'việc bắt đầu ngày mới hiệu quả'],
                ['en' => 'Taking the Bus Across Town', 'vi' => 'việc đi xe buýt qua thành phố'],
                ['en' => 'Shopping for the Week', 'vi' => 'việc mua sắm cho cả tuần'],
                ['en' => 'Sharing Household Jobs', 'vi' => 'việc chia sẻ công việc nhà'],
                ['en' => 'Planning a Family Meal', 'vi' => 'việc lên kế hoạch cho bữa ăn gia đình'],
                ['en' => 'Meeting a New Neighbour', 'vi' => 'việc làm quen với người hàng xóm mới'],
                ['en' => 'Managing Time After Work', 'vi' => 'việc quản lý thời gian sau giờ làm'],
                ['en' => 'Saving Energy at Home', 'vi' => 'việc tiết kiệm năng lượng tại nhà'],
                ['en' => 'Organising a Weekend Trip', 'vi' => 'việc tổ chức chuyến đi cuối tuần'],
                ['en' => 'Using a Phone with Balance', 'vi' => 'việc sử dụng điện thoại cân bằng'],
            ],
            SkillActivity::TOPIC_HEALTH_MEDICINE => [
                ['en' => 'Building Better Sleep Habits', 'vi' => 'việc xây dựng thói quen ngủ tốt hơn'],
                ['en' => 'Choosing a Balanced Lunch', 'vi' => 'việc chọn bữa trưa cân bằng'],
                ['en' => 'Preparing for a Doctor Visit', 'vi' => 'việc chuẩn bị cho buổi khám bác sĩ'],
                ['en' => 'Talking About Mental Well-being', 'vi' => 'việc trao đổi về sức khỏe tinh thần'],
                ['en' => 'Using Antibiotics Responsibly', 'vi' => 'việc sử dụng kháng sinh có trách nhiệm'],
                ['en' => 'Receiving Care Online', 'vi' => 'việc nhận dịch vụ chăm sóc trực tuyến'],
                ['en' => 'How Vaccines Protect a Community', 'vi' => 'cách vắc-xin bảo vệ cộng đồng'],
                ['en' => 'Creating Healthier City Streets', 'vi' => 'việc xây dựng đường phố lành mạnh hơn'],
                ['en' => 'Recovering After an Injury', 'vi' => 'việc phục hồi sau chấn thương'],
                ['en' => 'Staying Independent while Ageing', 'vi' => 'việc duy trì sự độc lập khi lớn tuổi'],
            ],
            SkillActivity::TOPIC_SCIENCE_TECH => [
                ['en' => 'Producing Cleaner Energy', 'vi' => 'việc sản xuất năng lượng sạch hơn'],
                ['en' => 'Artificial Intelligence in Daily Life', 'vi' => 'trí tuệ nhân tạo trong đời sống hằng ngày'],
                ['en' => 'Preparing for a Space Mission', 'vi' => 'việc chuẩn bị cho nhiệm vụ không gian'],
                ['en' => 'Monitoring Wildlife with Technology', 'vi' => 'việc theo dõi động vật hoang dã bằng công nghệ'],
                ['en' => 'Explaining Quantum Computers', 'vi' => 'việc giải thích máy tính lượng tử'],
                ['en' => 'Keeping Personal Data Safe', 'vi' => 'việc giữ an toàn cho dữ liệu cá nhân'],
                ['en' => 'Discussing Genetic Engineering', 'vi' => 'việc thảo luận về kỹ thuật di truyền'],
                ['en' => 'Working with Helpful Robots', 'vi' => 'việc làm việc cùng rô-bốt hỗ trợ'],
                ['en' => 'Reading a Climate Forecast', 'vi' => 'việc đọc dự báo khí hậu'],
                ['en' => 'Inventing Stronger Materials', 'vi' => 'việc phát minh vật liệu bền hơn'],
            ],
            SkillActivity::TOPIC_EDUCATION_CAREER => [
                ['en' => 'Learning a New Skill as an Adult', 'vi' => 'việc học kỹ năng mới khi trưởng thành'],
                ['en' => 'Choosing Vocational Training', 'vi' => 'việc lựa chọn đào tạo nghề'],
                ['en' => 'Studying Effectively from Home', 'vi' => 'việc học hiệu quả tại nhà'],
                ['en' => 'Learning from a Mentor', 'vi' => 'việc học hỏi từ người cố vấn'],
                ['en' => 'Preparing for a Career Change', 'vi' => 'việc chuẩn bị chuyển đổi nghề nghiệp'],
                ['en' => 'Working in a Mixed Team', 'vi' => 'việc làm trong nhóm đa chuyên môn'],
                ['en' => 'Improving Reading Skills', 'vi' => 'việc cải thiện kỹ năng đọc'],
                ['en' => 'Learning During an Internship', 'vi' => 'việc học hỏi trong kỳ thực tập'],
                ['en' => 'Practising Critical Thinking', 'vi' => 'việc rèn luyện tư duy phản biện'],
                ['en' => 'Planning a Career with Automation', 'vi' => 'việc lập kế hoạch nghề nghiệp trong thời đại tự động hóa'],
            ],
            SkillActivity::TOPIC_SPORTS_LIFESTYLE => [
                ['en' => 'Learning through Team Sports', 'vi' => 'việc học hỏi qua thể thao đồng đội'],
                ['en' => 'Training Safely for a Long Run', 'vi' => 'việc tập luyện an toàn cho đường chạy dài'],
                ['en' => 'Using Yoga to Improve Balance', 'vi' => 'việc tập yoga để cải thiện thăng bằng'],
                ['en' => 'Spending More Time Outdoors', 'vi' => 'việc dành nhiều thời gian ngoài trời'],
                ['en' => 'Recovering after Hard Training', 'vi' => 'việc phục hồi sau buổi tập nặng'],
                ['en' => 'Opening Sport to Everyone', 'vi' => 'việc tạo cơ hội thể thao cho mọi người'],
                ['en' => 'Taking Regular Movement Breaks', 'vi' => 'việc nghỉ vận động thường xuyên'],
                ['en' => 'Travelling with Greater Care', 'vi' => 'việc du lịch có trách nhiệm hơn'],
                ['en' => 'Understanding Competitive Gaming', 'vi' => 'việc tìm hiểu thể thao điện tử cạnh tranh'],
                ['en' => 'Sleeping Well before Competition', 'vi' => 'việc ngủ đủ trước khi thi đấu'],
            ],
            SkillActivity::TOPIC_CULTURE_SOCIETY => [
                ['en' => 'Sharing Space in a Growing City', 'vi' => 'việc chia sẻ không gian trong thành phố đang phát triển'],
                ['en' => 'Protecting Local Heritage', 'vi' => 'việc bảo vệ di sản địa phương'],
                ['en' => 'Finding Belonging after Migration', 'vi' => 'việc tìm cảm giác thuộc về sau khi di cư'],
                ['en' => 'Improving Online Conversations', 'vi' => 'việc cải thiện các cuộc trò chuyện trực tuyến'],
                ['en' => 'Understanding How Languages Change', 'vi' => 'việc tìm hiểu cách ngôn ngữ thay đổi'],
                ['en' => 'Creating Public Art Together', 'vi' => 'việc cùng nhau sáng tạo nghệ thuật công cộng'],
                ['en' => 'Taking Part in Local Decisions', 'vi' => 'việc tham gia vào quyết định địa phương'],
                ['en' => 'Learning through Cultural Exchange', 'vi' => 'việc học hỏi qua trao đổi văn hóa'],
                ['en' => 'Supporting an Ageing Population', 'vi' => 'việc hỗ trợ dân số đang già hóa'],
                ['en' => 'Choosing Products More Ethically', 'vi' => 'việc lựa chọn sản phẩm có đạo đức hơn'],
            ],
        ];
    }

    private static function difficultyProfile($level, $isSentence)
    {
        $mode = $isSentence ? 'translation sentence' : 'guided paragraph';
        $profiles = [
            'A1' => 'Simple present tense, familiar vocabulary, and literal meaning.',
            'A2' => 'Past and future forms, common connectors, and directly stated details.',
            'B1' => 'Compound and complex sentences, reasons, opinions, and common phrasal verbs.',
            'B2' => 'Balanced argument, varied clauses, qualifications, and explicit trade-offs.',
            'C1' => 'Academic register, inversion, hedging, counterargument, synthesis, and nuanced inference.',
            'C2' => 'Mastery-level register, precise rhetorical control, implicit meaning, synthesis, and stylistic flexibility.',
        ];

        return ucfirst($mode) . ': ' . $profiles[$level];
    }

    private static function levelSubtitle($level, $isSentence)
    {
        return ($isSentence ? 'Sentence Translation ' : 'Paragraph Writing ') . $level;
    }

    private static function pronoun($person)
    {
        return in_array($person, ['Maya', 'Sofia', 'Lina', 'Amara', 'Nora'], true) ? 'she' : 'he';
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

    private static function placesVi()
    {
        return [
            'thư viện cộng đồng',
            'bến xe buýt trung tâm',
            'khu chợ của khu phố',
            'trung tâm y tế công cộng',
            'ngôi trường ven sông',
            'trung tâm công nghệ thành phố',
            'nhà thi đấu thể thao địa phương',
            'bảo tàng lịch sử',
            'xưởng thực hành của trường đại học',
            'phòng họp hội đồng thị trấn',
        ];
    }
}

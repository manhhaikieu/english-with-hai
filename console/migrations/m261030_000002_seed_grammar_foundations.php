<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000002_seed_grammar_foundations extends Migration
{
    private const TOPIC_SLUGS = [
        'be-am-is-are',
        'plural-nouns',
        'articles-a-an-the',
        'present-simple',
        'present-continuous',
        'yes-no-questions',
    ];

    public function safeUp()
    {
        $now = time();
        $topics = [
            ['be-am-is-are', 'Nền tảng', 'Foundations', 'Động từ to be', 'Be: am / is / are', 'Dùng am, is và are để mô tả người, vật và trạng thái.', 'Use am, is and are to describe people, things and states.', 'I am a student.', 10],
            ['plural-nouns', 'Nền tảng', 'Foundations', 'Số nhiều của danh từ', 'Plural nouns', 'Nhận biết và tạo danh từ số nhiều thường gặp.', 'Recognize and form common plural nouns.', 'two books, three boxes', 20],
            ['articles-a-an-the', 'Nền tảng', 'Foundations', 'Mạo từ a / an / the', 'Articles: a / an / the', 'Chọn mạo từ phù hợp theo ngữ cảnh.', 'Choose the right article for the context.', 'an apple, the sun', 30],
            ['present-simple', 'Các thì', 'Tenses', 'Thì hiện tại đơn', 'Present Simple', 'Nói về thói quen, sự thật và lịch trình.', 'Talk about habits, facts and schedules.', 'She works every day.', 10],
            ['present-continuous', 'Các thì', 'Tenses', 'Thì hiện tại tiếp diễn', 'Present Continuous', 'Diễn tả hành động đang xảy ra quanh thời điểm nói.', 'Describe actions happening around now.', 'He is reading now.', 20],
            ['yes-no-questions', 'Câu hỏi và phủ định', 'Questions and negatives', 'Câu hỏi Yes / No', 'Yes / No questions', 'Đặt và trả lời câu hỏi Yes / No cơ bản.', 'Ask and answer basic Yes / No questions.', 'Do you like tea?', 10],
        ];
        foreach ($topics as $topic) {
            $exists = (new Query())->from('{{%grammar_topic}}')->where(['slug' => $topic[0]])->exists($this->db);
            if (!$exists) {
                $status = $topic[0] === 'present-simple' ? 'published' : 'draft';
                $this->insert('{{%grammar_topic}}', [
                    'slug' => $topic[0], 'category_vi' => $topic[1], 'category_en' => $topic[2],
                    'name_vi' => $topic[3], 'name_en' => $topic[4], 'summary_vi' => $topic[5], 'summary_en' => $topic[6],
                    'example' => $topic[7], 'sort_order' => $topic[8], 'status' => $status, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $topicId = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => 'present-simple'])->scalar($this->db);
        $lessonExists = (new Query())->from('{{%grammar_lesson}}')->where(['topic_id' => $topicId, 'slug' => 'negative-and-questions'])->exists($this->db);
        if (!$lessonExists) {
            $content = [
                'situation' => [
                    'title_vi' => 'Bạn muốn hỏi bạn mới về thói quen của họ',
                    'title_en' => 'Ask a new friend about their habits',
                    'body_vi' => 'Dùng hiện tại đơn khi nói về những việc lặp lại hoặc lịch sinh hoạt.',
                    'body_en' => 'Use the present simple for repeated actions and routines.',
                    'examples' => ['Do you work on Sundays?', "No, I don’t. I work from Monday to Friday."],
                ],
                'rule' => [
                    'title_vi' => 'Thêm do / does, động từ giữ nguyên',
                    'title_en' => 'Add do / does and keep the base verb',
                    'body_vi' => "Phủ định: S + do/does + not + V. Câu hỏi: Do/Does + S + V? Với he, she, it dùng does.",
                    'body_en' => 'Negative: S + do/does + not + V. Question: Do/Does + S + V? Use does with he, she and it.',
                    'examples' => ["I don’t work on Sunday.", "Does she like coffee?"],
                ],
                'examples' => [
                    'title_vi' => 'Nghe và đọc các câu mẫu',
                    'title_en' => 'Read the examples',
                    'body_vi' => 'Quan sát vị trí của do, does, don’t và doesn’t.',
                    'body_en' => 'Notice the position of do, does, don’t and doesn’t.',
                    'examples' => ['Do they live here?', 'He does not drive to work.', "She doesn’t like spicy food.", 'Does your brother play football?'],
                ],
                'common_errors' => [
                    'title_vi' => 'Hai lỗi người Việt hay mắc',
                    'title_en' => 'Two common mistakes',
                    'body_vi' => 'Không thêm s sau does/doesn’t và không dùng is/are trước động từ thường.',
                    'body_en' => 'Do not add s after does/doesn’t, and do not put is/are before a main verb.',
                    'examples' => ['Does she like coffee? ✓', 'Does she likes coffee? ✗', 'Do you work here? ✓', 'Are you work here? ✗'],
                ],
                'memory_tip' => [
                    'title_vi' => '“Does” đã mang dấu hiệu s rồi',
                    'title_en' => 'Does already carries the s marker',
                    'body_vi' => 'Khi đã có does hoặc doesn’t, động từ chính trở về dạng nguyên mẫu.',
                    'body_en' => 'After does or doesn’t, the main verb returns to its base form.',
                    'examples' => ['does + like', "doesn’t + work"],
                ],
                'quick_check' => [
                    'title_vi' => 'Chọn câu hoàn chỉnh',
                    'title_en' => 'Choose the complete sentence',
                    'body_vi' => 'Hoàn thành bài luyện ngắn để kiểm tra kiến thức vừa học.',
                    'body_en' => 'Complete a short practice to check what you learned.',
                    'examples' => [],
                ],
            ];
            $this->insert('{{%grammar_lesson}}', [
                'topic_id' => $topicId, 'slug' => 'negative-and-questions',
                'title_vi' => 'Phủ định và câu hỏi với do / does', 'title_en' => 'Negatives and questions with do / does',
                'objective_vi' => 'Tạo được câu phủ định và câu hỏi Yes / No với do / does.',
                'objective_en' => 'Form negatives and Yes / No questions with do / does.',
                'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE), 'position' => 1,
                'estimated_minutes' => 8, 'source' => 'manual', 'approval_status' => 'approved',
                'status' => 'published', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $lessonId = (new Query())->select('id')->from('{{%grammar_lesson}}')->where(['topic_id' => $topicId, 'slug' => 'negative-and-questions'])->scalar($this->db);
        if (!(new Query())->from('{{%grammar_question}}')->where(['topic_id' => $topicId])->exists($this->db)) {
            $questions = [
                ['multiple_choice', 'Chọn đáp án: She ___ like spicy food.', ['don’t', 'doesn’t', 'isn’t', 'not'], ["doesn't", 'doesn’t'], 'She là ngôi thứ ba số ít nên dùng doesn’t.', 1],
                ['fill_blank', 'Điền từ: ___ your parents live in Da Nang?', [], ['do'], 'Your parents là số nhiều nên dùng Do.', 1],
                ['word_order', 'Sắp xếp thành câu hỏi: you / Do / work / on Sundays?', ['you', 'Do', 'work', 'on Sundays?'], ['Do you work on Sundays?'], 'Do đứng đầu câu hỏi, sau đó là chủ ngữ và động từ nguyên mẫu.', 1],
                ['error_correction', 'Sửa lỗi: Does he works here?', [], ['Does he work here?'], 'Sau does, động từ work giữ nguyên mẫu.', 2],
                ['translation', 'Dịch sang tiếng Anh: Cô ấy không uống cà phê.', [], ["She doesn't drink coffee.", 'She does not drink coffee.'], 'Dùng doesn’t + động từ nguyên mẫu drink.', 2],
                ['multiple_choice', '___ your brother play football?', ['Do', 'Does', 'Is', 'Are'], ['does'], 'Your brother là ngôi thứ ba số ít nên dùng Does.', 1],
                ['fill_blank', "I ___ work on Sundays. (don't / doesn't)", [], ["don't", 'do not'], 'Chủ ngữ I dùng don’t.', 1],
                ['error_correction', 'Sửa lỗi: Are they live near here?', [], ['Do they live near here?'], 'Với động từ thường live, dùng trợ động từ Do.', 2],
            ];
            foreach ($questions as $question) {
                $this->insert('{{%grammar_question}}', [
                    'topic_id' => $topicId, 'lesson_id' => $lessonId, 'scope' => 'practice', 'type' => $question[0],
                    'prompt' => $question[1], 'options_json' => json_encode($question[2], JSON_UNESCAPED_UNICODE),
                    'accepted_answers_json' => json_encode($question[3], JSON_UNESCAPED_UNICODE),
                    'explanation_vi' => $question[4], 'difficulty' => $question[5], 'source' => 'manual',
                    'approval_status' => 'approved', 'status' => 'active', 'attempt_count' => 0, 'correct_count' => 0,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function safeDown()
    {
        $ids = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => self::TOPIC_SLUGS])->column($this->db);
        if ($ids) {
            $this->delete('{{%grammar_topic}}', ['id' => $ids]);
        }
    }
}

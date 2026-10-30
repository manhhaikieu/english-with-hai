<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000004_expand_grammar_topic_catalog extends Migration
{
    private const ORIGINAL_SLUGS = [
        'be-am-is-are', 'plural-nouns', 'articles-a-an-the',
        'present-simple', 'present-continuous', 'yes-no-questions',
    ];

    public function safeUp()
    {
        $now = time();
        foreach ($this->topics() as $topic) {
            $attributes = [
                'category_vi' => $topic[1],
                'category_en' => $topic[2],
                'name_vi' => $topic[3],
                'name_en' => $topic[4],
                'summary_vi' => $topic[5],
                'summary_en' => $topic[6],
                'example' => $topic[7],
                'sort_order' => $topic[8],
                'is_extended' => $topic[9],
                'status' => 'published',
                'updated_at' => $now,
            ];
            $id = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => $topic[0]])->scalar($this->db);
            if ($id) {
                $this->update('{{%grammar_topic}}', $attributes, ['id' => $id]);
            } else {
                $this->insert('{{%grammar_topic}}', array_merge(['slug' => $topic[0], 'created_at' => $now], $attributes));
            }
        }
        $draftContent = json_encode([
            'situation' => ['title' => 'Tình huống', 'body' => 'Nội dung đang được biên soạn.'],
            'rule' => ['title' => 'Quy tắc', 'body' => 'Nội dung đang được biên soạn.'],
            'examples' => ['title' => 'Ví dụ', 'items' => []],
            'common_errors' => ['title' => 'Lỗi hay gặp', 'items' => []],
            'memory_tip' => ['title' => 'Mẹo nhớ', 'body' => 'Nội dung đang được biên soạn.'],
            'quick_check' => ['title' => 'Thử nhanh', 'items' => []],
        ], JSON_UNESCAPED_UNICODE);
        foreach ($this->topics() as $topic) {
            if (!$topic[9]) {
                continue;
            }
            $topicId = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => $topic[0]])->scalar($this->db);
            $exists = (new Query())->from('{{%grammar_lesson}}')->where(['topic_id' => $topicId, 'slug' => 'draft-overview'])->exists($this->db);
            if (!$exists) {
                $this->insert('{{%grammar_lesson}}', [
                    'topic_id' => $topicId,
                    'slug' => 'draft-overview',
                    'title_vi' => 'Bài tổng quan (bản nháp)',
                    'title_en' => 'Overview lesson (draft)',
                    'objective_vi' => 'Nội dung chờ biên tập và phê duyệt.',
                    'objective_en' => 'Content awaiting editing and approval.',
                    'content_json' => $draftContent,
                    'position' => 1,
                    'estimated_minutes' => 8,
                    'source' => 'manual',
                    'approval_status' => 'pending',
                    'status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function safeDown()
    {
        $newSlugs = array_values(array_diff(array_column($this->topics(), 0), self::ORIGINAL_SLUGS));
        $this->delete('{{%grammar_topic}}', ['slug' => $newSlugs]);
        $this->update('{{%grammar_topic}}', ['is_extended' => false], ['slug' => self::ORIGINAL_SLUGS]);
    }

    private function topics(): array
    {
        return [
            ['be-am-is-are', 'Nền tảng', 'Foundations', 'Động từ to be', 'Be: am / is / are', 'Dùng am, is và are để mô tả người, vật và trạng thái.', 'Use am, is and are to describe people, things and states.', 'I am a student.', 10, false],
            ['plural-nouns', 'Nền tảng', 'Foundations', 'Số nhiều của danh từ', 'Plural nouns', 'Nhận biết và tạo danh từ số nhiều thường gặp.', 'Recognize and form common plural nouns.', 'two books, three boxes', 20, false],
            ['articles-a-an-the', 'Nền tảng', 'Foundations', 'Mạo từ a / an / the', 'Articles: a / an / the', 'Chọn mạo từ phù hợp theo ngữ cảnh.', 'Choose the right article for the context.', 'an apple, the sun', 30, false],
            ['pronouns-possessives', 'Nền tảng', 'Foundations', 'Đại từ và tính từ sở hữu', 'Pronouns and possessives', 'Dùng đại từ và từ sở hữu đúng vị trí trong câu.', 'Use pronouns and possessives in the right position.', 'This is my bag.', 40, false],

            ['present-simple', 'Các thì', 'Tenses', 'Thì hiện tại đơn', 'Present Simple', 'Nói về thói quen, công việc và sự thật hằng ngày.', 'Talk about routines, work and everyday facts.', 'She works every day.', 10, false],
            ['present-continuous', 'Các thì', 'Tenses', 'Thì hiện tại tiếp diễn', 'Present Continuous', 'Diễn tả hành động đang xảy ra quanh thời điểm nói.', 'Describe actions happening around now.', 'He is reading now.', 20, false],
            ['past-simple-regular', 'Các thì', 'Tenses', 'Quá khứ đơn: động từ có quy tắc', 'Past Simple (regular)', 'Kể lại hành động đã kết thúc bằng động từ có quy tắc.', 'Describe finished actions with regular verbs.', 'We visited Hue.', 30, false],
            ['past-simple-irregular', 'Các thì', 'Tenses', 'Quá khứ đơn: động từ bất quy tắc', 'Past Simple (irregular)', 'Kể lại hành động đã kết thúc bằng động từ bất quy tắc.', 'Describe finished actions with irregular verbs.', 'I went home late.', 40, false],
            ['past-continuous', 'Các thì', 'Tenses', 'Thì quá khứ tiếp diễn', 'Past Continuous', 'Nói về hành động đang diễn ra tại một thời điểm trong quá khứ.', 'Describe an action in progress at a past time.', 'I was reading at eight.', 50, true],
            ['future-forms', 'Các thì', 'Tenses', 'Tương lai: will và be going to', 'Future forms', 'Phân biệt dự đoán, quyết định và kế hoạch tương lai.', 'Distinguish predictions, decisions and future plans.', 'I will call you later.', 60, false],
            ['present-perfect', 'Các thì', 'Tenses', 'Hiện tại hoàn thành', 'Present Perfect', 'Liên hệ trải nghiệm hoặc hành động trong quá khứ với hiện tại.', 'Connect past experiences and actions to the present.', 'I have lived here for 3 years.', 70, false],
            ['present-perfect-continuous', 'Các thì', 'Tenses', 'Hiện tại hoàn thành tiếp diễn', 'Present Perfect Continuous', 'Nhấn mạnh quá trình kéo dài đến hiện tại.', 'Emphasize an activity continuing until now.', 'She has been studying all morning.', 80, true],
            ['past-perfect', 'Các thì', 'Tenses', 'Quá khứ hoàn thành', 'Past Perfect', 'Diễn tả hành động xảy ra trước một hành động quá khứ khác.', 'Describe an action before another past action.', 'They had left before I arrived.', 90, true],
            ['past-perfect-continuous', 'Các thì', 'Tenses', 'Quá khứ hoàn thành tiếp diễn', 'Past Perfect Continuous', 'Nhấn mạnh quá trình kéo dài trước một mốc quá khứ.', 'Emphasize duration before a past point.', 'He had been waiting for an hour.', 100, true],
            ['future-continuous', 'Các thì', 'Tenses', 'Tương lai tiếp diễn', 'Future Continuous', 'Nói về hành động sẽ đang diễn ra trong tương lai.', 'Describe an action in progress at a future time.', 'I will be working at nine.', 110, true],
            ['future-perfect', 'Các thì', 'Tenses', 'Tương lai hoàn thành', 'Future Perfect', 'Nói về hành động sẽ hoàn tất trước một mốc tương lai.', 'Describe an action completed before a future point.', 'She will have finished by Friday.', 120, true],
            ['future-perfect-continuous', 'Các thì', 'Tenses', 'Tương lai hoàn thành tiếp diễn', 'Future Perfect Continuous', 'Nhấn mạnh khoảng thời gian kéo dài đến một mốc tương lai.', 'Emphasize duration up to a future point.', 'By June, I will have been working here for five years.', 130, true],

            ['yes-no-questions', 'Câu hỏi và phủ định', 'Questions and negatives', 'Câu hỏi Yes / No', 'Yes / No questions', 'Đặt và trả lời câu hỏi Yes / No cơ bản.', 'Ask and answer basic Yes / No questions.', 'Do you like tea?', 10, false],
            ['wh-questions', 'Câu hỏi và phủ định', 'Questions and negatives', 'Câu hỏi với Wh-', 'Wh- questions', 'Dùng từ để hỏi để tìm thông tin cụ thể.', 'Use question words to ask for specific information.', 'Where do you live?', 20, false],
            ['there-is-are', 'Câu hỏi và phủ định', 'Questions and negatives', 'There is / There are', 'There is / There are', 'Mô tả sự tồn tại và số lượng của người hoặc vật.', 'Describe the existence and number of people or things.', 'There are two chairs.', 30, false],

            ['can-could', 'Động từ khuyết thiếu', 'Modal verbs', 'Can và could', 'Can and could', 'Nói về khả năng, sự cho phép và lời đề nghị.', 'Talk about ability, permission and requests.', 'Can you help me?', 10, false],
            ['must-have-to-should', 'Động từ khuyết thiếu', 'Modal verbs', 'Must, have to, should', 'Must, have to, should', 'Nói về nghĩa vụ, sự cần thiết và lời khuyên.', 'Talk about obligation, necessity and advice.', 'You should rest.', 20, false],

            ['countable-uncountable', 'Danh từ và so sánh', 'Nouns and comparison', 'Danh từ đếm được và không đếm được', 'Countable and uncountable nouns', 'Chọn lượng từ phù hợp với từng loại danh từ.', 'Choose suitable quantifiers for each noun type.', 'some water, a book', 10, false],
            ['comparatives-superlatives', 'Danh từ và so sánh', 'Nouns and comparison', 'So sánh hơn và so sánh nhất', 'Comparatives and superlatives', 'So sánh hai hoặc nhiều người và vật.', 'Compare two or more people and things.', 'taller, the tallest', 20, false],

            ['first-conditional', 'Câu phức', 'Complex sentences', 'Câu điều kiện loại 1', 'First conditional', 'Nói về điều kiện có thể xảy ra trong tương lai.', 'Talk about possible future conditions.', 'If it rains, we stay home.', 10, false],
            ['passive-voice', 'Câu phức', 'Complex sentences', 'Câu bị động cơ bản', 'Passive voice', 'Nhấn mạnh hành động hoặc đối tượng chịu tác động.', 'Focus on an action or its receiver.', 'The cake was made by Mai.', 20, false],
            ['relative-clauses', 'Câu phức', 'Complex sentences', 'Mệnh đề quan hệ', 'Relative clauses', 'Nối thông tin mô tả người, vật hoặc nơi chốn.', 'Connect information describing people, things or places.', 'The man who called is my uncle.', 30, false],
        ];
    }
}

<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000005_publish_grammar_curriculum extends Migration
{
    public function safeUp()
    {
        $now = time();
        foreach ($this->curriculum() as $slug => $item) {
            $topic = (new Query())->from('{{%grammar_topic}}')->where(['slug' => $slug])->one($this->db);
            if (!$topic) {
                continue;
            }

            $correctExample = $item['correction'] ?? $item['examples'][0];
            $memoryExample = $item['memory_example'] ?? $item['examples'][2];
            $content = [
                'situation' => [
                    'title_vi' => 'Khi nào dùng?',
                    'title_en' => 'When do we use it?',
                    'body_vi' => $topic['summary_vi'],
                    'body_en' => $topic['summary_en'],
                    'examples' => [$item['examples'][0]],
                ],
                'rule' => [
                    'title_vi' => 'Quy tắc chính',
                    'title_en' => 'Core rule',
                    'body_vi' => $item['rule'],
                    'body_en' => $item['rule_en'],
                    'examples' => array_slice($item['examples'], 0, 2),
                ],
                'examples' => [
                    'title_vi' => 'Ví dụ theo ngữ cảnh',
                    'title_en' => 'Examples in context',
                    'body_vi' => 'Đọc thành tiếng và chú ý phần cấu trúc được dùng trong mỗi câu.',
                    'body_en' => 'Read aloud and notice the target structure in each sentence.',
                    'examples' => $item['examples'],
                ],
                'common_errors' => [
                    'title_vi' => 'Lỗi hay gặp',
                    'title_en' => 'Common mistake',
                    'body_vi' => 'Tránh viết: ' . $item['wrong'],
                    'body_en' => 'Avoid writing: ' . $item['wrong'],
                    'explanation_vi' => 'Câu sai chưa tuân theo quy tắc: ' . $item['rule'],
                    'explanation_en' => 'The incorrect sentence does not follow this rule: ' . $item['rule_en'],
                    'examples' => [$item['wrong'] . ' ✗', $correctExample . ' ✓'],
                ],
                'memory_tip' => [
                    'title_vi' => 'Mẹo nhớ',
                    'title_en' => 'Memory tip',
                    'body_vi' => $item['tip'],
                    'body_en' => $item['tip_en'],
                    'examples' => [$memoryExample],
                ],
                'quick_check' => [
                    'title_vi' => 'Thử nhanh',
                    'title_en' => 'Quick check',
                    'body_vi' => 'Hoàn thành bài luyện để kiểm tra khả năng áp dụng quy tắc.',
                    'body_en' => 'Complete the practice to check that you can apply the rule.',
                    'examples' => [],
                ],
            ];
            $lessonAttributes = [
                'title_vi' => 'Nắm vững ' . mb_strtolower($topic['name_vi'], 'UTF-8'),
                'title_en' => 'Master ' . $topic['name_en'],
                'objective_vi' => $topic['summary_vi'],
                'objective_en' => $topic['summary_en'],
                'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE),
                'estimated_minutes' => 8,
                'source' => 'manual',
                'approval_status' => 'approved',
                'status' => 'published',
                'published_at' => $now,
                'updated_at' => $now,
            ];
            $lesson = (new Query())->from('{{%grammar_lesson}}')->where(['topic_id' => $topic['id']])->orderBy(['position' => SORT_ASC])->one($this->db);
            if ($lesson) {
                $this->update('{{%grammar_lesson}}', $lessonAttributes, ['id' => $lesson['id']]);
                $lessonId = $lesson['id'];
            } else {
                $this->insert('{{%grammar_lesson}}', array_merge($lessonAttributes, [
                    'topic_id' => $topic['id'],
                    'slug' => 'curriculum-overview',
                    'position' => 1,
                    'created_at' => $now,
                ]));
                $lessonId = $this->db->getLastInsertID();
            }

            $questionCount = (int)(new Query())->from('{{%grammar_question}}')->where(['topic_id' => $topic['id']])->count('*', $this->db);
            if ($questionCount >= 5) {
                continue;
            }
            $questions = [
                ['multiple_choice', 'Chọn câu đúng về chủ điểm “' . $topic['name_vi'] . '”.', [$item['examples'][0], $item['wrong'], 'She do not likes it.', 'Does he works here?'], [$item['examples'][0]], 'Câu này dùng đúng cấu trúc: ' . $item['rule'], 1],
                ['fill_blank', $item['fill_prompt'], [], $item['fill_answers'], 'Đáp án phù hợp với quy tắc của chủ điểm này.', 1],
                ['error_correction', 'Sửa lỗi: ' . $item['wrong'], [], [$correctExample], 'So sánh với mẫu đúng và kiểm tra lại cấu trúc câu.', 2],
                ['multiple_choice', 'Quy tắc nào đúng cho “' . $topic['name_vi'] . '”?', [$item['rule'], 'Luôn thêm s vào mọi động từ trong câu.', 'Không cần quan tâm đến chủ ngữ.', 'Có thể bỏ trợ động từ trong mọi câu hỏi.'], [$item['rule']], 'Đây là quy tắc trọng tâm của chủ điểm.', 2],
                ['multiple_choice', 'Câu nào là một ví dụ đúng khác?', [$item['examples'][1], $item['wrong'], 'He are go to school.', 'They does not ready.'], [$item['examples'][1]], 'Câu được chọn áp dụng đúng cấu trúc đang học.', 1],
            ];
            foreach (array_slice($questions, 0, 5 - $questionCount) as $question) {
                $this->insert('{{%grammar_question}}', [
                    'topic_id' => $topic['id'],
                    'lesson_id' => $lessonId,
                    'scope' => 'practice',
                    'type' => $question[0],
                    'prompt' => $question[1],
                    'options_json' => json_encode($question[2], JSON_UNESCAPED_UNICODE),
                    'accepted_answers_json' => json_encode($question[3], JSON_UNESCAPED_UNICODE),
                    'explanation_vi' => $question[4],
                    'explanation_en' => null,
                    'difficulty' => $question[5],
                    'source' => 'manual',
                    'approval_status' => 'approved',
                    'status' => 'active',
                    'attempt_count' => 0,
                    'correct_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function safeDown()
    {
        echo "m261030_000005_publish_grammar_curriculum cannot be safely reverted without risking learner progress.\n";
        return false;
    }

    private function curriculum(): array
    {
        return [
            'be-am-is-are' => $this->item('S + am/is/are + danh từ hoặc tính từ. I dùng am; he/she/it dùng is; you/we/they dùng are.', 'Use am with I, is with he/she/it, and are with you/we/they.', ['I am a student.', 'They are ready.', 'She is happy.'], 'I is a student.', 'She ___ happy.', ['is'], 'Nhìn chủ ngữ trước rồi chọn am, is hoặc are.', 'Check the subject first, then choose am, is or are.'),
            'plural-nouns' => $this->item('Thường thêm s; thêm es sau s, x, ch, sh; một số danh từ có dạng số nhiều bất quy tắc.', 'Usually add s; add es after s, x, ch and sh; some nouns are irregular.', ['There are two books.', 'I see three boxes.', 'The children are playing.'], 'There are two book.', 'There are three ___. (box)', ['boxes'], 'Từ kết thúc bằng âm xì thường cần es.', 'Words ending in a hissing sound often take es.', null, 'I see three boxes.'),
            'articles-a-an-the' => $this->item('Dùng a trước phụ âm, an trước nguyên âm và the khi người nghe biết rõ đối tượng được nói đến.', 'Use a before a consonant sound, an before a vowel sound, and the for a specific known noun.', ['I ate an apple.', 'She bought a book.', 'The sun is bright.'], 'I ate a apple.', 'He has ___ umbrella.', ['an'], 'Chọn a/an theo âm đầu, không chỉ theo chữ cái đầu.', 'Choose a/an by the opening sound, not only the first letter.', null, 'I ate an apple.'),
            'pronouns-possessives' => $this->item('Đại từ làm chủ ngữ; tính từ sở hữu đứng trước danh từ: my, your, his, her, its, our, their.', 'Subject pronouns replace nouns; possessive adjectives come before nouns.', ['This is my bag.', 'She loves her family.', 'They finished their work.'], 'This is mine bag.', 'We love ___ school.', ['our'], 'Nếu phía sau có danh từ, hãy dùng tính từ sở hữu.', 'Use a possessive adjective when a noun follows.'),
            'present-continuous' => $this->item('S + am/is/are + V-ing để diễn tả hành động đang xảy ra hoặc tình huống tạm thời.', 'Use subject + am/is/are + verb-ing for actions happening now or temporary situations.', ['He is reading now.', 'They are studying English.', 'I am working from home this week.'], 'He reading now.', 'She is ___ dinner now. (cook)', ['cooking'], 'Luôn cần động từ to be trước V-ing.', 'Always put a form of be before the -ing verb.'),
            'past-simple-regular' => $this->item('Thêm -ed vào động từ có quy tắc để nói về hành động đã kết thúc trong quá khứ.', 'Add -ed to regular verbs for completed past actions.', ['We visited Hue.', 'She watched a film.', 'They played football yesterday.'], 'We visit Hue yesterday.', 'I ___ my room yesterday. (clean)', ['cleaned'], 'Có mốc quá khứ rõ ràng thì kiểm tra dạng V-ed.', 'With a finished past time, check for the -ed form.', 'We visited Hue yesterday.'),
            'past-simple-irregular' => $this->item('Động từ bất quy tắc dùng dạng quá khứ riêng và cần được ghi nhớ, ví dụ go–went, see–saw.', 'Irregular verbs use special past forms that must be learned, such as go–went and see–saw.', ['I went home late.', 'She saw a rainbow.', 'We had lunch at noon.'], 'I goed home late.', 'They ___ a great movie last night. (see)', ['saw'], 'Học động từ bất quy tắc theo nhóm và theo câu.', 'Learn irregular verbs in groups and in sentences.'),
            'past-continuous' => $this->item('S + was/were + V-ing cho hành động đang diễn ra tại một thời điểm trong quá khứ.', 'Use subject + was/were + verb-ing for an action in progress at a past time.', ['I was reading at eight.', 'They were sleeping when I called.', 'She was cooking dinner.'], 'I were reading at eight.', 'We ___ waiting at 9 p.m. (be)', ['were'], 'I/he/she/it dùng was; you/we/they dùng were.', 'Use was with I/he/she/it and were with you/we/they.'),
            'future-forms' => $this->item('Dùng will cho quyết định tức thời/dự đoán; be going to cho kế hoạch hoặc dấu hiệu rõ ràng.', 'Use will for instant decisions and predictions; use be going to for plans or clear evidence.', ['I will call you later.', 'We are going to travel next week.', 'Look at the clouds! It is going to rain.'], 'I will to call you later.', 'She is going to ___ abroad. (study)', ['study'], 'Sau will và be going to đều dùng động từ nguyên mẫu.', 'Use the base verb after both will and be going to.'),
            'present-perfect' => $this->item('S + have/has + V3 cho trải nghiệm hoặc hành động có liên hệ với hiện tại.', 'Use subject + have/has + past participle for experience or past actions connected to now.', ['I have lived here for three years.', 'She has finished her work.', 'They have never visited Japan.'], 'I have live here for three years.', 'He has ___ the email. (send)', ['sent'], 'He/she/it dùng has; các chủ ngữ khác dùng have.', 'Use has with he/she/it and have with other subjects.'),
            'present-perfect-continuous' => $this->item('S + have/has been + V-ing nhấn mạnh quá trình bắt đầu trong quá khứ và còn tiếp diễn.', 'Use have/has been + verb-ing for an activity continuing from the past until now.', ['She has been studying all morning.', 'I have been waiting for an hour.', 'They have been working since Monday.'], 'She has studying all morning.', 'We have been ___ since six. (work)', ['working'], 'Nhớ cụm have/has been trước V-ing.', 'Remember have/has been before the -ing verb.'),
            'past-perfect' => $this->item('S + had + V3 cho hành động hoàn thành trước một hành động quá khứ khác.', 'Use had + past participle for an action completed before another past action.', ['They had left before I arrived.', 'She had finished when he called.', 'I had never seen snow before that trip.'], 'They have left before I arrived.', 'He had ___ before noon. (leave)', ['left'], 'Hành động xảy ra trước dùng had + V3.', 'Use had + past participle for the earlier past action.'),
            'past-perfect-continuous' => $this->item('S + had been + V-ing nhấn mạnh khoảng thời gian kéo dài trước một mốc quá khứ.', 'Use had been + verb-ing to emphasize duration before a past point.', ['He had been waiting for an hour.', 'They had been driving all night.', 'I had been studying before dinner.'], 'He had waiting for an hour.', 'She had been ___ all day. (work)', ['working'], 'Dùng had been cho mọi chủ ngữ.', 'Use had been with every subject.'),
            'future-continuous' => $this->item('S + will be + V-ing cho hành động sẽ đang diễn ra tại một thời điểm tương lai.', 'Use will be + verb-ing for an action in progress at a future time.', ['I will be working at nine.', 'They will be flying tomorrow.', 'She will be studying this evening.'], 'I will working at nine.', 'We will be ___ at noon. (travel)', ['travelling', 'traveling'], 'Sau will be là V-ing.', 'Put an -ing verb after will be.'),
            'future-perfect' => $this->item('S + will have + V3 cho hành động sẽ hoàn tất trước một mốc tương lai.', 'Use will have + past participle for an action completed before a future point.', ['She will have finished by Friday.', 'We will have arrived by noon.', 'They will have completed the course.'], 'She will has finished by Friday.', 'I will have ___ by six. (finish)', ['finished'], 'Dấu hiệu thường gặp là by + mốc tương lai.', 'Look for by followed by a future deadline.', null, 'She will have finished by Friday.'),
            'future-perfect-continuous' => $this->item('S + will have been + V-ing nhấn mạnh thời lượng kéo dài đến một mốc tương lai.', 'Use will have been + verb-ing to emphasize duration up to a future point.', ['By June, I will have been working here for five years.', 'She will have been studying for three hours.', 'They will have been travelling all day.'], 'I will have working here for five years.', 'He will have been ___ for two hours. (run)', ['running'], 'Cấu trúc có đủ will + have + been + V-ing.', 'Keep all four parts: will + have + been + verb-ing.', 'I will have been working here for five years.'),
            'yes-no-questions' => $this->item('Đưa trợ động từ hoặc to be lên trước chủ ngữ để tạo câu hỏi trả lời Yes/No.', 'Move an auxiliary verb or be before the subject to form a Yes/No question.', ['Do you like tea?', 'Is she at home?', 'Can they swim?'], 'You do like tea?', '___ he work here?', ['does'], 'Xác định động từ chính trước khi chọn Do/Does/Did hoặc to be.', 'Identify the main verb before choosing Do/Does/Did or be.', null, 'Do you like tea?'),
            'wh-questions' => $this->item('Wh-word + trợ động từ + chủ ngữ + động từ; với to be, đặt to be ngay sau từ hỏi.', 'Use Wh-word + auxiliary + subject + verb; put be directly after the Wh-word.', ['Where do you live?', 'Why is she late?', 'When did they arrive?'], 'Where you live?', '___ do you go to school? (How/Does)', ['how'], 'Từ hỏi đứng đầu, sau đó giữ trật tự của câu hỏi.', 'Start with the question word, then use question word order.'),
            'there-is-are' => $this->item('There is dùng với danh từ số ít/không đếm được; There are dùng với danh từ số nhiều.', 'Use there is with singular or uncountable nouns and there are with plural nouns.', ['There are two chairs.', 'There is a book on the desk.', 'There is some water in the bottle.'], 'There is two chairs.', 'There ___ many students here.', ['are'], 'Nhìn danh từ ngay sau để chọn is hay are.', 'Check the following noun to choose is or are.'),
            'can-could' => $this->item('Can/could + động từ nguyên mẫu; could lịch sự hơn trong lời đề nghị và cũng diễn tả khả năng quá khứ.', 'Use can/could + base verb; could is more polite for requests and can express past ability.', ['Can you help me?', 'She could swim at five.', 'Could I open the window?'], 'Can you to help me?', 'He can ___ very fast. (run)', ['run'], 'Không dùng to hay chia động từ sau can/could.', 'Do not use to or a conjugated verb after can/could.'),
            'must-have-to-should' => $this->item('Must/have to diễn tả nghĩa vụ; should đưa ra lời khuyên. Sau modal dùng động từ nguyên mẫu.', 'Must/have to express obligation; should gives advice. Use a base verb after a modal.', ['You should rest.', 'I have to leave now.', 'Passengers must wear seat belts.'], 'You should to rest.', 'We must ___ on time. (arrive)', ['arrive'], 'Should là lời khuyên; must/have to mạnh hơn.', 'Should is advice; must/have to express stronger obligation.'),
            'countable-uncountable' => $this->item('Danh từ đếm được dùng a/an, many, few; không đếm được dùng much, little và không có dạng số nhiều.', 'Use a/an, many and few with countable nouns; much and little with uncountable nouns.', ['I need some water and a book.', 'How many apples are there?', 'We do not have much time.'], 'I need a water.', 'How ___ books do you have?', ['many'], 'Many đi với danh từ đếm được; much đi với không đếm được.', 'Use many with countable nouns and much with uncountable nouns.', 'I need some water.'),
            'comparatives-superlatives' => $this->item('So sánh hơn dùng -er/more + than; so sánh nhất dùng the + -est/most.', 'Use -er/more + than for comparatives and the -est/most for superlatives.', ['Mai is taller than Lan.', 'This is the most interesting book.', 'Today is hotter than yesterday.'], 'Mai is more tall than Lan.', 'This road is ___ than that one. (long)', ['longer'], 'So sánh nhất luôn nhớ “the”.', 'Remember the before a superlative.', null, 'This is the most interesting book.'),
            'first-conditional' => $this->item('If + hiện tại đơn, will + động từ nguyên mẫu cho điều kiện có thể xảy ra trong tương lai.', 'Use if + present simple, will + base verb for a possible future condition.', ['If it rains, we will stay home.', 'I will call you if I arrive early.', 'If she studies, she will pass.'], 'If it will rain, we stay home.', 'If you hurry, you ___ catch the bus.', ['will'], 'Không dùng will trong mệnh đề if loại 1.', 'Do not use will in the if-clause of the first conditional.'),
            'passive-voice' => $this->item('S + be + V3; động từ be thay đổi theo thì, còn V3 giữ nguyên.', 'Use subject + be + past participle; be changes with the tense while the participle remains.', ['The cake was made by Mai.', 'English is spoken worldwide.', 'The rooms are cleaned every day.'], 'The cake was make by Mai.', 'The email was ___ yesterday. (send)', ['sent'], 'Kiểm tra đủ hai phần: be và V3.', 'Check for both parts: be and the past participle.'),
            'relative-clauses' => $this->item('Who chỉ người, which chỉ vật, that có thể thay cho người hoặc vật trong mệnh đề xác định.', 'Use who for people, which for things, and that for people or things in defining clauses.', ['The man who called is my uncle.', 'This is the book that I bought.', 'The car which is outside is mine.'], 'The man which called is my uncle.', 'The woman ___ teaches us is kind.', ['who', 'that'], 'Người dùng who; vật dùng which; that dùng linh hoạt.', 'Use who for people, which for things, and that flexibly.'),
        ];
    }

    private function item(string $rule, string $ruleEn, array $examples, string $wrong, string $fillPrompt, array $fillAnswers, string $tip, string $tipEn, ?string $correction = null, ?string $memoryExample = null): array
    {
        return [
            'rule' => $rule,
            'rule_en' => $ruleEn,
            'examples' => $examples,
            'wrong' => $wrong,
            'fill_prompt' => $fillPrompt,
            'fill_answers' => $fillAnswers,
            'tip' => $tip,
            'tip_en' => $tipEn,
            'correction' => $correction,
            'memory_example' => $memoryExample,
        ];
    }
}

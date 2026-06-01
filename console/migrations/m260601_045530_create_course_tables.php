<?php

use yii\db\Migration;

class m260601_045530_create_course_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $now = time();

        // 1. Create Course Table
        $this->createTable('{{%course}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'description' => $this->text(),
            'image' => $this->string(255),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // 2. Create Course Word Junction Table
        $this->createTable('{{%course_word}}', [
            'course_id' => $this->integer()->notNull(),
            'word_id' => $this->integer()->notNull(),
        ]);

        $this->addPrimaryKey('pk-course_word', '{{%course_word}}', ['course_id', 'word_id']);

        // Foreign Keys
        $this->addForeignKey(
            'fk-course_word-course_id',
            '{{%course_word}}',
            'course_id',
            '{{%course}}',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-course_word-word_id',
            '{{%course_word}}',
            'word_id',
            '{{%word}}',
            'id',
            'CASCADE'
        );

        // 3. Seed Courses
        $this->batchInsert('{{%course}}',
            ['id', 'title', 'description', 'image', 'created_at', 'updated_at'],
            [
                [
                    1,
                    '1000 Từ vựng cơ bản',
                    'Kho từ vựng thông dụng và cốt lõi nhất giúp bạn xây dựng nền tảng tiếng Anh vững chắc hàng ngày.',
                    'https://images.unsplash.com/photo-1546410531-bb4caa6b424d?w=400&q=80',
                    $now,
                    $now
                ],
                [
                    2,
                    'IELTS 6.0 Academic',
                    'Tổng hợp các từ vựng học thuật nâng cao giúp bạn bứt phá band điểm trong bài thi nói và viết IELTS.',
                    'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=400&q=80',
                    $now,
                    $now
                ],
                [
                    3,
                    'Tiếng Anh chuyên ngành CNTT',
                    'Các thuật ngữ lập trình chuyên sâu, cấu trúc dữ liệu, và phát triển phần mềm dành riêng cho Lập trình viên.',
                    'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&q=80',
                    $now,
                    $now
                ]
            ]
        );

        // 4. Seed IT specialized words
        $this->batchInsert('{{%word}}',
            ['word', 'phonetic', 'definition', 'audio', 'example', 'example_translation', 'image', 'created_at', 'updated_at'],
            [
                [
                    'Algorithm',
                    'ˌæl.ɡə.rɪ.ðəm',
                    'Thuật toán; tập hợp các bước hữu hạn được xác định rõ ràng để giải quyết một bài toán hoặc thực hiện một tác vụ cụ thể trên máy tính.',
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/algorithm--_gb_1.mp3',
                    'The search algorithm helps to find database results in milliseconds.',
                    'Thuật toán tìm kiếm giúp tìm thấy kết quả cơ sở dữ liệu chỉ trong vài mili giây.',
                    'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?w=400&q=80',
                    $now,
                    $now
                ],
                [
                    'Database',
                    'ˈdeɪ.tə.beɪs',
                    'Cơ sở dữ liệu; một hệ thống lưu trữ dữ liệu điện tử có cấu trúc khoa học giúp dễ dàng truy cập, quản lý và cập nhật.',
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/database--_gb_1.mp3',
                    'We need to optimize the database query to improve performance.',
                    'Chúng ta cần tối ưu hóa truy vấn cơ sở dữ liệu để cải thiện hiệu năng hệ thống.',
                    'https://images.unsplash.com/photo-1544383835-bda2bc66a55d?w=400&q=80',
                    $now,
                    $now
                ],
                [
                    'Compiler',
                    'kəmˈpaɪ.lər',
                    'Trình biên dịch; một chương trình đặc biệt dịch mã nguồn lập trình bậc cao sang dạng mã máy để máy tính hiểu được.',
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/compiler--_gb_1.mp3',
                    'The compiler threw a syntax error because of a missing semicolon.',
                    'Trình biên dịch đã báo lỗi cú pháp do bị thiếu một dấu chấm phẩy.',
                    'https://images.unsplash.com/photo-1607799279861-4dd421887fb3?w=400&q=80',
                    $now,
                    $now
                ],
                [
                    'Array',
                    'əˈreɪ',
                    'Mảng; một cấu trúc dữ liệu lưu trữ một tập hợp tuần tự các phần tử có cùng kiểu dữ liệu, xác định bằng chỉ mục (index).',
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/array--_gb_1.mp3',
                    'An array index in PHP starts from zero by default.',
                    'Chỉ mục của một mảng trong ngôn ngữ PHP mặc định luôn bắt đầu từ số 0.',
                    'https://images.unsplash.com/photo-1504639725590-34d0984388bd?w=400&q=80',
                    $now,
                    $now
                ]
            ]
        );

        // 5. Query Word IDs dynamically to map relation
        $wordsMap = [
            'Serendipity' => 1, // Course 1
            'Ephemeral' => 1,   // Course 1
            'Resilient' => 2,   // Course 2
            'Eloquent' => 2,    // Course 2
            'Meticulous' => 2,  // Course 2
            'Algorithm' => 3,   // Course 3
            'Database' => 3,    // Course 3
            'Compiler' => 3,    // Course 3
            'Array' => 3,       // Course 3
        ];

        $relations = [];
        foreach ($wordsMap as $wordName => $courseId) {
            $wordId = $this->db->createCommand("SELECT id FROM {{%word}} WHERE word = :word")
                ->bindValue(':word', $wordName)
                ->queryScalar();
            if ($wordId) {
                $relations[] = [$courseId, $wordId];
            }
        }

        if (!empty($relations)) {
            $this->batchInsert('{{%course_word}}', ['course_id', 'word_id'], $relations);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-course_word-course_id', '{{%course_word}}');
        $this->dropForeignKey('fk-course_word-word_id', '{{%course_word}}');
        $this->dropTable('{{%course_word}}');
        $this->dropTable('{{%course}}');
        $this->delete('{{%word}}', ['word' => ['Algorithm', 'Database', 'Compiler', 'Array']]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260601_045530_create_course_tables cannot be reverted.\n";

        return false;
    }
    */
}

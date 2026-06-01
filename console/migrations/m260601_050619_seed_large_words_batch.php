<?php

use yii\db\Migration;

class m260601_050619_seed_large_words_batch extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $now = time();

        // 1. Seed Words without phonetic and audio (our sync command will fetch them!)
        $wordsData = [
            // 1000 Từ vựng cơ bản (Course 1)
            ['Adventure', 'Cuộc phiêu lưu; chuyến hành trình mạo hiểm đầy thú vị.', 'Traveling to a new country is a great adventure.', 'Du lịch đến một đất nước mới là một cuộc phiêu lưu tuyệt vời.', 'https://images.unsplash.com/photo-1501555088652-021faa106b9b?w=400&q=80'],
            ['Beautiful', 'Đẹp, xinh đẹp; mang lại cảm giác dễ chịu về mặt thẩm mỹ hoặc tâm hồn.', 'What a beautiful sunset over the beach!', 'Thật là một cảnh hoàng hôn tuyệt đẹp trên bãi biển!', 'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?w=400&q=80'],
            ['Creative', 'Sáng tạo; có khả năng tạo ra những ý tưởng hoặc sản phẩm mới mẻ.', 'She came up with a creative solution to the problem.', 'Cô ấy đã nghĩ ra một giải pháp sáng tạo cho vấn đề.', 'https://images.unsplash.com/photo-1459865264687-595d652de67e?w=400&q=80'],
            ['Generous', 'Rộng lượng, hào phóng; sẵn lòng cho đi tiền bạc hoặc sự giúp đỡ.', 'It was very generous of you to buy us dinner.', 'Bạn thật hào phóng khi khao chúng tôi bữa tối.', 'https://images.unsplash.com/photo-1593113598332-cd288d649433?w=400&q=80'],
            ['Happiness', 'Sự hạnh phúc; trạng thái vui vẻ, thỏa mãn tinh thần.', 'True happiness comes from helping others.', 'Hạnh phúc đích thực đến từ việc giúp đỡ người khác.', 'https://images.unsplash.com/photo-1516627145497-ae6968895b74?w=400&q=80'],
            ['Harmony', 'Sự hài hòa, hòa hợp giữa các yếu tố hoặc con người.', 'Living in harmony with nature is essential.', 'Sống hòa hợp với thiên nhiên là điều thiết yếu.', 'https://images.unsplash.com/photo-1447752875215-b2761acb3c5d?w=400&q=80'],
            ['Inspire', 'Truyền cảm hứng; kích thích trí sáng tạo hoặc thúc đẩy hành động.', 'Her story of recovery inspires many patients.', 'Câu câu chuyện hồi phục của cô ấy truyền cảm hứng cho rất nhiều bệnh nhân.', 'https://images.unsplash.com/photo-1488190211105-8b0e65b80b4e?w=400&q=80'],
            ['Optimistic', 'Lạc quan; luôn tin tưởng vào những điều tốt đẹp trong tương lai.', 'He remains optimistic about the future of his startup.', 'Anh ấy vẫn rất lạc quan về tương lai của dự án khởi nghiệp của mình.', 'https://images.unsplash.com/photo-1525253086316-d0c936c814f8?w=400&q=80'],
            ['Passionate', 'Đam mê; có tình cảm nồng nhiệt hoặc niềm yêu thích mãnh liệt.', 'She is highly passionate about environmental conservation.', 'Cô ấy rất đam mê công tác bảo tồn môi trường.', 'https://images.unsplash.com/photo-1513258496099-48168024aec0?w=400&q=80'],
            ['Success', 'Sự thành công; đạt được kết quả mong đợi hoặc địa vị mong muốn.', 'Hard work is key to professional success.', 'Chăm chỉ làm việc là chìa khóa dẫn đến thành công trong sự nghiệp.', 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=400&q=80'],

            // IELTS 6.0 Academic (Course 2)
            ['Acquire', 'Thu được, đạt được (thông qua quá trình nỗ lực, học hỏi kỹ năng, kiến thức).', 'Children acquire foreign languages very quickly.', 'Trẻ em tiếp thu ngôn ngữ nước ngoài rất nhanh.', 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?w=400&q=80'],
            ['Ambiguous', 'Mơ hồ, nhập nhằng; khó hiểu rõ nghĩa hoặc có nhiều hơn một nghĩa.', 'The instructions were ambiguous, leading to confusion.', 'Các hướng dẫn rất mơ hồ, dẫn đến sự bối rối cho mọi người.', 'https://images.unsplash.com/photo-1509062522246-3755977927d7?w=400&q=80'],
            ['Collaborate', 'Hợp tác, cộng tác làm việc chung vì một mục tiêu cụ thể.', 'Researchers from different countries collaborate on the project.', 'Các nhà nghiên cứu từ các quốc gia khác nhau hợp tác trong dự án này.', 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=400&q=80'],
            ['Diversify', 'Đa dạng hóa; làm cho phong phú hoặc thay đổi cấu trúc sản phẩm.', 'The company decided to diversify its product range.', 'Công ty đã quyết định đa dạng hóa danh mục sản phẩm của mình.', 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=400&q=80'],
            ['Formidable', 'Ghê gớm, đáng gờm; gây sợ hãi, e ngại hoặc kính nể do sức mạnh to lớn.', 'The opponent was a formidable player with great experience.', 'Đối thủ là một đấu thủ đáng gờm với kinh nghiệm dày dặn.', 'https://images.unsplash.com/photo-1511406361295-0a1ff814c0ce?w=400&q=80'],
            ['Inevitable', 'Không thể tránh khỏi; chắc chắn sẽ xảy ra.', 'Change is an inevitable part of life.', 'Thay đổi là một phần không thể tránh khỏi của cuộc sống.', 'https://images.unsplash.com/photo-1490730141103-6cac27aaab94?w=400&q=80'],
            ['Plausible', 'Hợp lý, đáng tin cậy; có vẻ đúng hoặc có khả năng xảy ra thực tế.', 'Her explanation for the delay sounded perfectly plausible.', 'Lời giải thích của cô ấy cho sự chậm trễ nghe có vẻ hoàn toàn hợp lý.', 'https://images.unsplash.com/photo-1521791136368-1a8682707636?w=400&q=80'],
            ['Substantial', 'Đáng kể, quan trọng; lớn lao về quy mô hoặc giá trị.', 'A substantial amount of money was donated to the charity.', 'Một số tiền đáng kể đã được quyên góp cho quỹ từ thiện.', 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?w=400&q=80'],

            // Tiếng Anh chuyên ngành CNTT (Course 3)
            ['Variable', 'Biến số; một vùng bộ nhớ máy tính dùng để lưu trữ giá trị có thể thay đổi.', 'A variable must be declared before it can be used.', 'Một biến phải được khai báo trước khi nó có thể được sử dụng.', 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=400&q=80'],
            ['Function', 'Hàm; một khối mã lệnh độc lập có thể tái sử dụng để thực hiện một nhiệm vụ.', 'This function returns the sum of two integers.', 'Hàm này nhận đầu vào và trả về tổng của hai số nguyên.', 'https://images.unsplash.com/photo-1542831371-29b0f74f9713?w=400&q=80'],
            ['Object', 'Đối tượng; một thực thể runtime chứa cả dữ liệu (thuộc tính) và phương thức (hành vi).', 'In OOP, an object is an instance of a class.', 'Trong OOP, một đối tượng là một thực thể đại diện của một lớp.', 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&q=80'],
            ['Inheritance', 'Tính kế thừa; cơ chế cho phép một lớp con sử dụng lại mã nguồn của lớp cha.', 'Inheritance allows code reuse in object-oriented programming.', 'Tính kế thừa giúp tối ưu hóa tái sử dụng mã nguồn trong lập trình OOP.', 'https://images.unsplash.com/photo-1605810230434-7631ac76ec81?w=400&q=80'],
            ['Framework', 'Bộ khung; cấu trúc lập trình chứa thư viện và tiêu chuẩn giúp viết app nhanh.', 'Yii2 is a highly efficient PHP framework.', 'Yii2 là một framework ngôn ngữ PHP có hiệu năng cực kỳ cao.', 'https://images.unsplash.com/photo-1531403009284-440f080d1e12?w=400&q=80'],
            ['Interface', 'Giao diện; bản thiết kế chỉ định nghĩa các phương thức mà lớp thực thi phải viết.', 'A class implements an interface by writing its methods.', 'Một lớp thực thi một giao diện bằng cách viết mã cụ thể cho các phương thức của nó.', 'https://images.unsplash.com/photo-1581291518655-9523c932ded7?w=400&q=80'],
            ['Server', 'Máy chủ; hệ thống cung cấp tài nguyên hoặc dịch vụ cho các thiết bị khác mạng.', 'The database server is running on localhost port 3306.', 'Máy chủ cơ sở dữ liệu đang hoạt động tốt tại cổng 3306.', 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=400&q=80'],
            ['Client', 'Máy khách; thiết bị hoặc ứng dụng gửi yêu cầu dịch vụ tới máy chủ.', 'DBeaver is an excellent database client application.', 'DBeaver là một ứng dụng client quản trị database vô cùng xuất sắc.', 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=400&q=80'],
            ['Protocol', 'Giao thức; tập hợp các quy chuẩn truyền nhận dữ liệu giữa các thiết bị mạng.', 'HTTPS is a secure data transfer protocol.', 'HTTPS là giao thức truyền tải dữ liệu mã hóa an toàn phổ biến hiện nay.', 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=400&q=80'],
        ];

        // 2. Batch insert into word table
        $now = time();
        $wordsToInsert = [];
        foreach ($wordsData as $item) {
            $wordsToInsert[] = [
                $item[0], // word
                null,     // phonetic (will be synced via API)
                $item[1], // definition
                null,     // audio (will be synced via API)
                $item[2], // example
                $item[3], // example_translation
                $item[4], // image
                $now,
                $now
            ];
        }

        $this->batchInsert('{{%word}}',
            ['word', 'phonetic', 'definition', 'audio', 'example', 'example_translation', 'image', 'created_at', 'updated_at'],
            $wordsToInsert
        );

        // 3. Map word IDs to course IDs
        $relations = [];
        foreach ($wordsData as $index => $item) {
            $wordName = $item[0];
            $courseId = 1; // Default basic
            if ($index >= 10 && $index < 18) {
                $courseId = 2; // IELTS
            } elseif ($index >= 18) {
                $courseId = 3; // IT
            }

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
        $wordsToDelete = [
            'Adventure', 'Beautiful', 'Creative', 'Generous', 'Happiness', 'Harmony', 'Inspire', 'Optimistic', 'Passionate', 'Success',
            'Acquire', 'Ambiguous', 'Collaborate', 'Diversify', 'Formidable', 'Inevitable', 'Plausible', 'Substantial',
            'Variable', 'Function', 'Object', 'Inheritance', 'Framework', 'Interface', 'Server', 'Client', 'Protocol'
        ];
        $this->delete('{{%word}}', ['word' => $wordsToDelete]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260601_050619_seed_large_words_batch cannot be reverted.\n";

        return false;
    }
    */
}

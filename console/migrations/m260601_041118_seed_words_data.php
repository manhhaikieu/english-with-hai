<?php

use yii\db\Migration;

class m260601_041118_seed_words_data extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $now = time();
        $this->batchInsert('{{%word}}', 
            ['word', 'phonetic', 'definition', 'audio', 'example', 'example_translation', 'image', 'created_at', 'updated_at'], 
            [
                [
                    'Serendipity', 
                    'ˌser.ənˈdɪp.ə.ti', 
                    'Sự tình cờ may mắn; duyên kỳ ngộ khi tìm thấy thứ gì đó giá trị một cách bất ngờ.', 
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/serendipity--_gb_1.mp3', 
                    'Finding my old diary was a stroke of pure serendipity.', 
                    'Việc tìm thấy cuốn nhật ký cũ của tôi là một sự may mắn vô cùng tình cờ.', 
                    'https://images.unsplash.com/photo-1518156677180-95a2893f3e9f?w=400&q=80',
                    $now, 
                    $now
                ],
                [
                    'Ephemeral', 
                    'ɪˈfem.ər.əl', 
                    'Phù du, chóng tàn, tồn tại trong thời gian rất ngắn.', 
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/ephemeral--_gb_1.mp3', 
                    'Fame in the world of social media is often highly ephemeral.', 
                    'Sự nổi tiếng trong thế giới mạng xã hội thường rất chóng tàn.', 
                    'https://images.unsplash.com/photo-1509114397022-ed747cca3f65?w=400&q=80',
                    $now, 
                    $now
                ],
                [
                    'Resilient', 
                    'rɪˈzɪl.jənt', 
                    'Kiên cường, có khả năng phục hồi nhanh chóng sau biến cố.', 
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/resilient--_gb_1.mp3', 
                    'She is a resilient woman who never gives up on her dreams.', 
                    'Cô ấy là một người phụ nữ kiên cường, người không bao giờ từ bỏ ước mơ của mình.', 
                    'https://images.unsplash.com/photo-1507034589631-9433cc6bc453?w=400&q=80',
                    $now, 
                    $now
                ],
                [
                    'Eloquent', 
                    'el.ə.kwənt', 
                    'Hùng biện, có tài ăn nói lưu loát và đầy sức thuyết phục.', 
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/eloquent--_gb_1.mp3', 
                    'His eloquent speech touched the hearts of everyone in the audience.', 
                    'Bài phát biểu hùng hồn của anh ấy đã chạm đến trái tim của mọi người trong khán phòng.', 
                    'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=400&q=80',
                    $now, 
                    $now
                ],
                [
                    'Meticulous', 
                    'məˈtɪk.jə.ləs', 
                    'Tỉ mỉ, kỹ lưỡng, hết sức cẩn thận từng chi tiết nhỏ.', 
                    'https://ssl.gstatic.com/dictionary/static/sounds/oxford/meticulous--_gb_1.mp3', 
                    'He was meticulous about keeping his desk clean and organized.', 
                    'Anh ấy cực kỳ tỉ mỉ trong việc giữ bàn làm việc của mình sạch sẽ và ngăn nắp.', 
                    'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=400&q=80',
                    $now, 
                    $now
                ]
            ]
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->truncateTable('{{%word}}');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260601_041118_seed_words_data cannot be reverted.\n";

        return false;
    }
    */
}

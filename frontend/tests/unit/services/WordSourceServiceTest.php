<?php

namespace frontend\tests\unit\services;

use backend\services\WordSourceService;
use PHPUnit\Framework\TestCase;

class WordSourceServiceTest extends TestCase
{
    public function testBuildsStableSuggestionMetadata(): void
    {
        $metadata = (new WordSourceService())->buildMetadata([
            'level' => 'B1',
            'frequencyRank' => 42,
            'score' => 0.91,
            'reason' => 'Phù hợp chủ đề',
        ], [
            'topic' => 'Công nghệ thông tin',
            'normalizedTopic' => 'information technology',
            'aiUsed' => true,
        ]);

        $this->assertSame('Công nghệ thông tin', $metadata['topic']);
        $this->assertSame('information technology', $metadata['normalized_topic']);
        $this->assertSame('B1', $metadata['level']);
        $this->assertSame(42, $metadata['frequency_rank']);
        $this->assertSame(0.91, $metadata['score']);
        $this->assertSame('Phù hợp chủ đề', $metadata['reason']);
        $this->assertTrue($metadata['ai_ranked']);
    }
}

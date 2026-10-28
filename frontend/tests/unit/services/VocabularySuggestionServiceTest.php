<?php

namespace frontend\tests\unit\services;

use backend\services\VocabularySuggestionService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class VocabularySuggestionServiceTest extends TestCase
{
    public function testNormalizesAndScoresLevelRanges(): void
    {
        $reflection = new ReflectionClass(VocabularySuggestionService::class);
        $service = $reflection->newInstanceWithoutConstructor();

        $normalize = $reflection->getMethod('normalizeLevelRange');
        $normalize->setAccessible(true);
        $distance = $reflection->getMethod('levelDistance');
        $distance->setAccessible(true);

        $this->assertSame('A2-C2', $normalize->invoke($service, 'a2-c2'));
        $this->assertSame(0, $distance->invoke($service, 'A2', 'A2-C2'));
        $this->assertSame(0, $distance->invoke($service, 'B2', 'A2-C2'));
        $this->assertSame(0, $distance->invoke($service, 'C2', 'A2-C2'));
        $this->assertSame(1, $distance->invoke($service, 'A1', 'A2-C2'));
    }

    public function testRejectsArpabetAndUntranslatedDefinitions(): void
    {
        $reflection = new ReflectionClass(VocabularySuggestionService::class);
        $service = $reflection->newInstanceWithoutConstructor();

        $this->assertSame('kræft', $service->normalizePhonetic('K R AE1 F T'));
        $this->assertSame('koʊdər', $service->normalizePhonetic('K OW1 D ER0'));
        $this->assertTrue($service->needsPhoneticRepair('K R AE1 F T'));
        $this->assertFalse($service->needsPhoneticRepair('/krɑːft/'));
        $this->assertSame('krɑːft', $service->normalizePhonetic('/krɑːft/'));
        $this->assertFalse($service->looksLikeVietnameseDefinition('A skilled occupation.'));
        $this->assertFalse($service->looksLikeVietnameseDefinition('Nghĩa của từ craft'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('Nghề thủ công; kỹ năng thực hành.'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('gỡ lỗi'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('Hệ thống'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('ti vi'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('theo'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('sau, sau khi.'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('xung quanh, xung quanh.'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('anh em (nam).'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('tham gia'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('nhanh'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('an ninh'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('vai'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('da'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('con trai'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('tivi'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('sai'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('Nam Phi'));
        $this->assertTrue($service->looksLikeVietnameseDefinition('Canada'));
        $this->assertFalse($service->looksLikeVietnameseDefinition('Praise & Encouragement'));
        $this->assertFalse($service->looksLikeVietnameseDefinition('Daily Work Communication'));
    }
}

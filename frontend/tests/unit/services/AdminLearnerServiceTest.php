<?php

namespace frontend\tests\unit\services;

use backend\services\AdminLearnerService;
use PHPUnit\Framework\TestCase;

class AdminLearnerServiceTest extends TestCase
{
    public function testSanitizeMetadataRemovesSecretsRecursively()
    {
        $service = new AdminLearnerService();
        $safe = $service->sanitizeMetadata([
            'model' => 'gemini-fixture',
            'api_key' => 'secret',
            'nested' => [
                'authorization' => 'Bearer secret',
                'total_tokens' => 42,
                'prompt_text' => 'private prompt',
            ],
        ]);

        $this->assertSame('gemini-fixture', $safe['model']);
        $this->assertSame(42, $safe['nested']['total_tokens']);
        $this->assertArrayNotHasKey('api_key', $safe);
        $this->assertArrayNotHasKey('authorization', $safe['nested']);
        $this->assertArrayNotHasKey('prompt_text', $safe['nested']);
    }

    public function testDecodeJsonFailsClosedForInvalidInput()
    {
        $service = new AdminLearnerService();

        $this->assertSame([], $service->decodeJson('{invalid json'));
    }
}

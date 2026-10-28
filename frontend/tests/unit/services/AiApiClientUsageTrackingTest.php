<?php

namespace frontend\tests\unit\services;

use common\components\AiApiClient;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class AiApiClientUsageTrackingTest extends TestCase
{
    public function testOnlySkillEndpointsAreTrackedAsAiUsage()
    {
        $reflection = new ReflectionClass(AiApiClient::class);
        $client = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('isUsageEndpoint');
        $method->setAccessible(true);

        foreach (['reading', 'listening', 'writing', 'speaking', 'vocabulary'] as $skill) {
            $matches = null;
            $arguments = ['/api/v1/' . $skill . '/evaluate', &$matches];
            $this->assertTrue($method->invokeArgs($client, $arguments));
        }

        foreach (['/api/v1/system/capabilities', '/api/v1/system/health', '/health'] as $path) {
            $matches = null;
            $arguments = [$path, &$matches];
            $this->assertFalse($method->invokeArgs($client, $arguments));
        }
    }
}

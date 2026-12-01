<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests;

use PHPUnit\Framework\TestCase;

final class ArchitectureTest extends TestCase
{
    public function testContractAndInternalLayersDoNotDependOnThinkPHP(): void
    {
        $contractFiles = glob(__DIR__ . '/../src/support/contracts/*.php');
        $internalFiles = glob(__DIR__ . '/../src/support/internal/*.php');
        $files = array_merge(
            is_array($contractFiles) ? $contractFiles : [],
            is_array($internalFiles) ? $internalFiles : []
        );

        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $content = file_get_contents($file);
            self::assertIsString($content);
            self::assertDoesNotMatchRegularExpression('/(?<![\w\\\\])think\\\\/', $content, $file);
        }
    }
}

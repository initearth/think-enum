<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

enum NoFrameworkEnum: string
{
    use Initearth\enum\think\support\traits\EnumEnhance;

    case ACTIVE = 'active';
}

$description = NoFrameworkEnum::ACTIVE->description();

if ($description !== 'Active') {
    fwrite(STDERR, sprintf("Expected 'Active', got '%s'\n", $description));
    exit(1);
}

echo "no-framework smoke ok\n";

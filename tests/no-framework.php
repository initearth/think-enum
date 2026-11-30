<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

enum NoFrameworkEnum: string
{
    use Initearth\enum\think\support\traits\EnumEnhance;

    case ACTIVE = 'active';
}

if (class_exists(\think\facade\Lang::class)) {
    fwrite(STDERR, "ThinkPHP must not be installed for this smoke test\n");
    exit(1);
}

$description = NoFrameworkEnum::ACTIVE->description();

if ($description !== 'Active') {
    fwrite(STDERR, sprintf("Expected 'Active', got '%s'\n", $description));
    exit(1);
}

echo "no-framework smoke ok\n";

<?php

namespace App\Domain\Onboarding;

final readonly class SetupStep
{
    public function __construct(
        public string $title,
        public string $description,
        public bool $done,
        public bool $available,
        public ?string $href = null,
        public ?string $action = null,
    ) {}
}

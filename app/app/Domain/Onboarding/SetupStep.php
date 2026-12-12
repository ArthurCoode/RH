<?php

namespace App\Domain\Onboarding;

/**
 * Um passo da configuração inicial mostrada no painel.
 */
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

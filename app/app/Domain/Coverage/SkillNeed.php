<?php

namespace App\Domain\Coverage;

final readonly class SkillNeed
{
    public function __construct(
        public int $skillId,
        public int $people,
    ) {}
}

<?php

namespace App\Domain\Coverage;

/**
 * "Em todo horário aberto, pelo menos N pessoa(s) com a competência X."
 */
final readonly class SkillNeed
{
    public function __construct(
        public int $skillId,
        public int $people,
    ) {}
}

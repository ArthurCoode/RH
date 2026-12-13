<?php

namespace App\Domain\Scheduling\Enums;

enum ScheduleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

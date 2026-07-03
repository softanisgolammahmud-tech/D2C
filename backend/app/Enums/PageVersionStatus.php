<?php

declare(strict_types=1);

namespace App\Enums;

enum PageVersionStatus: string
{
    case Published = 'published';
    case Superseded = 'superseded';
}

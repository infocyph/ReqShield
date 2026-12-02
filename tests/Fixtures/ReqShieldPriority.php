<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Tests\Fixtures;

enum ReqShieldPriority: int
{
    public const string LABEL = 'high';

    case Low = 1;
    case High = 2;
}

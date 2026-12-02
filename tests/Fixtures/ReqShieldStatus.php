<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Tests\Fixtures;

enum ReqShieldStatus: string
{
    public const string LABEL = 'draft';

    case Draft = 'draft';
    case Published = 'published';
}

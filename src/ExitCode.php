<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

enum ExitCode: int
{
    case Success = 0;
    case Failure = 1;
    case InvalidInput = 2;
}

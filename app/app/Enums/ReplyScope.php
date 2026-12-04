<?php

namespace App\Enums;

enum ReplyScope: string
{
    case Clinical = 'clinical';
    case Conversational = 'conversational';
    case OutOfScope = 'out_of_scope';
}

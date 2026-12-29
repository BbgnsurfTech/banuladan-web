<?php

namespace App\Enums;

enum Role: string
{
    case Member = 'member';
    case Custodian = 'custodian';
    case Elder = 'elder';
    case Admin = 'admin';
}

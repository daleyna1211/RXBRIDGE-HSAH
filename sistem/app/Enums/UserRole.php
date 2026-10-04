<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Prescriber = 'prescriber';
    case Dis = 'dis';
    case Kpf = 'kpf';
    case Director = 'director';
    case Ufl = 'ufl';
    case OpIp = 'op_ip';
}

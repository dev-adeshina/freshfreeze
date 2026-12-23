<?php

namespace App\Domains\Order\Enums;

enum OrderChannel: string
{
    case Web = 'web';
    case Api = 'api';
    case WhatsApp = 'whatsapp';
}

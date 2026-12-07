<?php

namespace App\Enums;

enum ChannelEnum: string
{
    case Email = 'EMAIL';
    case Whatsapp = 'WHATSAPP';
    case Push = 'PUSH';

    public function label(): string
    {
        return match ($this) {
            self::Email => __('Email'),
            self::Whatsapp => __('WhatsApp'),
            self::Push => __('Push'),
        };
    }
}

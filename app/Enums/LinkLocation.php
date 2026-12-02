<?php

namespace App\Enums;

enum LinkLocation: string
{
    case Sidebar = 'sidebar';
    case Footer = 'footer';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}

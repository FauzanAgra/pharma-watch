<?php

namespace App\Enums;

enum InputMethod: string
{
    case Manual = 'manual';
    case AiOcr = 'ai_ocr';
    case DemoSample = 'demo_sample';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Input Manual',
            self::AiOcr => 'AI Scan Faktur',
            self::DemoSample => 'Contoh Faktur Demo',
        };
    }
}

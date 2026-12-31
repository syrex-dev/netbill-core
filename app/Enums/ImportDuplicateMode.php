<?php

namespace App\Enums;

enum ImportDuplicateMode: string
{
    case Skip = 'skip';
    case Update = 'update';

    public function label(): string
    {
        return match ($this) {
            self::Skip => 'Lewati duplikat',
            self::Update => 'Perbarui data yang ada',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Skip->value => self::Skip->label(),
            self::Update->value => self::Update->label(),
        ];
    }
}

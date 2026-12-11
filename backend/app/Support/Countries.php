<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class Countries
{
    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function all(): array
    {
        $decoded = json_decode((string) file_get_contents(resource_path('data/countries.json')), true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * @return array<int, mixed>
     */
    public static function rule(): array
    {
        return ['required', 'string', 'size:2', Rule::in(self::codes())];
    }
}

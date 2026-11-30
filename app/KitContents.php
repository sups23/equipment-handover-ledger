<?php
declare(strict_types=1);
namespace App;

use Illuminate\Validation\ValidationException;

final class KitContents
{
    public static function parse(string $input): array
    {
        $lines = preg_split('/\R/u', trim($input));
        if (count($lines) > 40) throw ValidationException::withMessages(['contents' => 'Use up to 40 item lines.']);
        $counts = [];
        $labels = [];
        foreach ($lines as $line) {
            // Brackets delimit nested PHP form names on the checkout and return forms.
            if (!preg_match('/^([1-9][0-9]{0,2})\s+([^\[\]\p{C}]{1,80})$/uD', trim($line), $match)) {
                throw ValidationException::withMessages(['contents' => 'Use a quantity from 1 to 999 and an item label on each line. Brackets are reserved.']);
            }
            $label = trim($match[2]);
            $key = mb_strtolower($label);
            if ($label === '' || isset($labels[$key])) throw ValidationException::withMessages(['contents' => 'Give each item a distinct label.']);
            $labels[$key] = true;
            $counts[$label] = (int)$match[1];
        }
        return $counts;
    }
}

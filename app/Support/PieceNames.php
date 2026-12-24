<?php

namespace App\Support;

/**
 * Profile and piece names from config/cutting.php in the language of the current request.
 *
 * The English name is the translation key (lang/ar.json), so config stays readable and a name
 * without a translation simply stays as it is.
 */
class PieceNames
{
    /**
     * Translates 'profile', 'label' and 'name' in a list of cut-list lines, offcuts or window rules.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public static function translate(array $rows): array
    {
        return array_map(function (array $row) {
            foreach (['profile', 'label', 'name'] as $field) {
                if (isset($row[$field])) {
                    $row[$field] = self::name($row[$field]);
                }
            }

            return $row;
        }, $rows);
    }

    /** The English name of a profile from config, whatever language it came in; any other name stays as it is. */
    public static function original(string $profile): string
    {
        static $arabic = null;
        $arabic ??= json_decode(file_get_contents(lang_path('ar.json')), true);

        return array_search($profile, $arabic, true) ?: $profile;
    }

    /** "W1 Frame horizontal": the window reference stays in front, only the name is translated. */
    private static function name(string $text): string
    {
        [, $reference, $name] = preg_match('/^(W\d+ )(.+)$/', $text, $match) ? $match : [$text, '', $text];

        return $reference.__($name);
    }
}

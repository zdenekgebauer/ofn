<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal\Rule;

use ZdenekGebauer\Ofn\Internal\Values;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\Violation;
use ZdenekGebauer\Ofn\ViolationCode;

/**
 * @internal
 */
final class TextRule
{
    // well-formed tag by RFC 5646, section 2.1, without grandfathered tags
    private const string LANGUAGE_TAG = '~^(?:(?:[a-z]{2,3}(?:-[a-z]{3}){0,3}|[a-z]{4,8})(?:-[a-z]{4})?'
        . '(?:-(?:[a-z]{2}|\d{3}))?(?:-(?:[a-z\d]{5,8}|\d[a-z\d]{3}))*(?:-[a-wyz\d](?:-[a-z\d]{2,8})+)*'
        . '(?:-x(?:-[a-z\d]{1,8})+)?|x(?:-[a-z\d]{1,8})+)$~iD';

    /** @return \Generator<int, Violation> */
    public static function check(Text $text, string $path): \Generator
    {
        $translations = Values::translations($text);
        foreach ($translations as $language => $value) {
            if (preg_match(self::LANGUAGE_TAG, (string)$language) !== 1) {
                yield Violation::error(
                    ViolationCode::INVALID_LANGUAGE_CODE,
                    $path,
                    sprintf('Language code "%s" does not conform to BCP 47', $language),
                );
            }

            if (!StringRule::isUtf8($value)) {
                yield Violation::error(
                    ViolationCode::INVALID_ENCODING,
                    $path,
                    sprintf('Text in language "%s" is not valid UTF-8', $language),
                );
            }
        }

        if (!isset($translations['cs']) && !isset($translations['en'])) {
            yield Violation::error(ViolationCode::MISSING_LANGUAGE, $path, 'Text must be in Czech or English');
        }
    }
}

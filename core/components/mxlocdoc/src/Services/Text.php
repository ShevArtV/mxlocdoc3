<?php
namespace MxLocDoc\Services;

/**
 * UTF-8 helpers: a single broken byte must not take the whole response down.
 *
 * @package mxlocdoc
 */
class Text
{
    public static function isValid($value)
    {
        return preg_match('//u', (string)$value) === 1;
    }

    /**
     * Replace invalid bytes, keep everything else as is.
     *
     * @param string $value
     * @return string
     */
    public static function clean($value)
    {
        $value = (string)$value;
        if (self::isValid($value)) {
            return $value;
        }
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }

        return (string)preg_replace('/[\x80-\xFF]/', '?', $value);
    }
}

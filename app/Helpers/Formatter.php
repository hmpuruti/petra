<?php

namespace App\Helpers;

use Brick\PhoneNumber\PhoneNumber;
use Brick\PhoneNumber\PhoneNumberFormat;
use Brick\PhoneNumber\PhoneNumberParseException;

class Formatter
{
    public static function parsePhone($raw_number, string $country = 'GB')
    {
        if(is_string($raw_number))
        {
            try {
                $phone = PhoneNumber::parse($raw_number, $country);

                return $phone->format(PhoneNumberFormat::INTERNATIONAL);
            } catch (PhoneNumberParseException $e) {
                // 'The string supplied is too short to be a phone number.'
                return $raw_number;
            }
        }
    }

    public static function isValidPhone($raw_number, string $country = 'GB')
    {
        if(is_string($raw_number))
        {
            try {
                $number = PhoneNumber::parse($raw_number, $country);

                return $number->isPossibleNumber();
            } catch (PhoneNumberParseException $e) {
                return false;
            }
        }

        return false;
    }

    public static function parsePostcode($value)
    {
        return strtoupper(preg_replace('/\s/', '', strval($value)));
    }

    public static function parseEmail($value)
    {
        return strtolower(trim(strval($value)));
    }
}

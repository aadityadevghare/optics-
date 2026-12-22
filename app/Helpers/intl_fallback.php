<?php

/**
 * FILE: intl_fallback.php
 *
 * PURPOSE:
 * Provides pure-PHP fallback implementations for core PHP `intl` extension
 * classes (`Locale`, `IntlDateFormatter`, `NumberFormatter`, `MessageFormatter`)
 * ONLY when `ext-intl` is not loaded in the PHP runtime (for example, default
 * macOS XAMPP PHP 8.2 builds).
 *
 * RESPONSIBILITIES:
 * 1. Allow CodeIgniter 4 core services (`Time`, `IncomingRequest`, `Response`,
 *    `Language`, and `spark` CLI) to boot cleanly without `ext-intl`.
 * 2. Remain completely dormant whenever `ext-intl` is installed and enabled.
 *
 * CONNECTED MODEL:
 * None (bootstrap compatibility helper).
 *
 * LOCATION:
 * app/Helpers/
 */

if (! extension_loaded('intl')) {
    if (! class_exists('Locale', false)) {
        /**
         * Lightweight fallback for PHP's Locale class when ext-intl is unavailable.
         */
        class Locale
        {
            private static string $defaultLocale = 'en';

            /**
             * FUNCTION: getDefault()
             *
             * PURPOSE:
             * Returns the active default locale string.
             *
             * WHY IT IS REQUIRED:
             * CodeIgniter 4 calls Locale::getDefault() during request, CLI, and Time setup.
             */
            public static function getDefault(): string
            {
                return self::$defaultLocale;
            }

            /**
             * FUNCTION: setDefault()
             *
             * PURPOSE:
             * Sets the active default locale string.
             *
             * WHY IT IS REQUIRED:
             * CodeIgniter 4 calls Locale::setDefault() when initializing IncomingRequest.
             */
            public static function setDefault(string $locale): bool
            {
                self::$defaultLocale = $locale !== '' ? $locale : 'en';

                return true;
            }

            /**
             * FUNCTION: getPrimaryLanguage()
             *
             * PURPOSE:
             * Extracts the primary language subtag from a locale string.
             *
             * WHY IT IS REQUIRED:
             * Supports basic locale parsing if requested by framework helpers.
             */
            public static function getPrimaryLanguage(string $locale): ?string
            {
                $parts = preg_split('/[-_]/', $locale);

                return $parts[0] ?? null;
            }

            /**
             * FUNCTION: acceptFromHttp()
             *
             * PURPOSE:
             * Extracts the preferred locale from an HTTP Accept-Language header.
             *
             * WHY IT IS REQUIRED:
             * Provides compatibility if locale negotiation is enabled.
             */
            public static function acceptFromHttp(string $header): string
            {
                $parts = explode(',', $header);
                $first = trim(explode(';', $parts[0] ?? 'en')[0]);

                return $first !== '' ? str_replace('-', '_', $first) : 'en';
            }
        }
    }

    if (! class_exists('IntlDateFormatter', false)) {
        /**
         * Lightweight fallback for PHP's IntlDateFormatter when ext-intl is unavailable.
         */
        class IntlDateFormatter
        {
            public const FULL      = 0;
            public const LONG      = 1;
            public const MEDIUM    = 2;
            public const SHORT     = 3;
            public const NONE      = -1;
            public const GREGORIAN = 1;

            private ?string $locale;
            private int $dateType;
            private int $timeType;
            private ?string $timezone;
            private string $pattern;

            /**
             * FUNCTION: __construct()
             *
             * PURPOSE:
             * Initializes formatter defaults for date/time rendering.
             *
             * WHY IT IS REQUIRED:
             * Mirrors the native IntlDateFormatter constructor signature.
             */
            public function __construct(
                ?string $locale,
                int $dateType = self::MEDIUM,
                int $timeType = self::MEDIUM,
                mixed $timezone = null,
                mixed $calendar = null,
                string $pattern = ''
            ) {
                $this->locale   = $locale;
                $this->dateType = $dateType;
                $this->timeType = $timeType;
                $this->timezone = is_string($timezone) ? $timezone : null;
                $this->pattern  = $pattern;
            }

            /**
             * FUNCTION: format()
             *
             * PURPOSE:
             * Formats a timestamp or DateTimeInterface using standard PHP date formatting.
             *
             * WHY IT IS REQUIRED:
             * Allows date formatting without fatal errors when ext-intl is absent.
             */
            public function format(mixed $datetime): string|false
            {
                if ($datetime instanceof DateTimeInterface) {
                    return $datetime->format('Y-m-d H:i:s');
                }

                if (is_int($datetime) || is_numeric($datetime)) {
                    return date('Y-m-d H:i:s', (int) $datetime);
                }

                return false;
            }

            /**
             * FUNCTION: formatObject()
             *
             * PURPOSE:
             * Formats a DateTimeInterface object used by CodeIgniter's Time class.
             *
             * WHY IT IS REQUIRED:
             * CodeIgniter\I18n\TimeTrait::toLocalizedString() invokes formatObject().
             */
            public static function formatObject(
                DateTimeInterface $datetime,
                mixed $format = null,
                ?string $locale = null
            ): string|false {
                if (is_string($format) && $format !== '') {
                    $phpFormat = strtr($format, [
                        'yyyy' => 'Y',
                        'yy'   => 'y',
                        'MMMM' => 'F',
                        'MMM'  => 'M',
                        'MM'   => 'm',
                        'dd'   => 'd',
                        'HH'   => 'H',
                        'hh'   => 'h',
                        'mm'   => 'i',
                        'ss'   => 's',
                        'a'    => 'A',
                    ]);

                    return $datetime->format($phpFormat);
                }

                return $datetime->format('Y-m-d H:i:s');
            }
        }
    }

    if (! class_exists('NumberFormatter', false)) {
        /**
         * Lightweight fallback for PHP's NumberFormatter when ext-intl is unavailable.
         */
        class NumberFormatter
        {
            public const DECIMAL         = 1;
            public const CURRENCY        = 2;
            public const PERCENT         = 3;
            public const SCIENTIFIC      = 4;
            public const SPELLOUT        = 5;
            public const ORDINAL         = 6;
            public const DURATION        = 7;
            public const FRACTION_DIGITS = 8;

            private string $locale;
            private int $style;
            private int $fractionDigits = 2;

            /**
             * FUNCTION: __construct()
             *
             * PURPOSE:
             * Stores locale and numeric formatting style.
             *
             * WHY IT IS REQUIRED:
             * Mirrors native NumberFormatter instantiation in CodeIgniter helpers.
             */
            public function __construct(string $locale, int $style, ?string $pattern = null)
            {
                $this->locale = $locale;
                $this->style  = $style;
            }

            /**
             * FUNCTION: setAttribute()
             *
             * PURPOSE:
             * Sets supported formatter attributes such as fraction digits.
             *
             * WHY IT IS REQUIRED:
             * CodeIgniter number_helper sets FRACTION_DIGITS before formatting.
             */
            public function setAttribute(int $attribute, int|float $value): bool
            {
                if ($attribute === self::FRACTION_DIGITS) {
                    $this->fractionDigits = max(0, (int) $value);
                }

                return true;
            }

            /**
             * FUNCTION: format()
             *
             * PURPOSE:
             * Formats numeric values as decimal, percent, or currency fallback strings.
             *
             * WHY IT IS REQUIRED:
             * Ensures number formatting works safely without ext-intl.
             */
            public function format(int|float $num, int $type = 0): string|false
            {
                if ($this->style === self::PERCENT) {
                    return number_format($num * 100, $this->fractionDigits) . '%';
                }

                return number_format((float) $num, $this->fractionDigits);
            }

            /**
             * FUNCTION: formatCurrency()
             *
             * PURPOSE:
             * Formats a numeric amount with its currency code prefix.
             *
             * WHY IT IS REQUIRED:
             * Supports currency formatting fallback if invoked without ext-intl.
             */
            public function formatCurrency(float $amount, string $currency): string|false
            {
                $symbol = $currency === 'INR' ? '₹' : ($currency . ' ');

                return $symbol . number_format($amount, $this->fractionDigits);
            }
        }
    }

    if (! class_exists('MessageFormatter', false)) {
        /**
         * Lightweight fallback for PHP's MessageFormatter when ext-intl is unavailable.
         */
        class MessageFormatter
        {
            private string $locale;
            private string $pattern;

            /**
             * FUNCTION: __construct()
             *
             * PURPOSE:
             * Stores locale and message pattern.
             *
             * WHY IT IS REQUIRED:
             * Mirrors native MessageFormatter constructor used by Language class.
             */
            public function __construct(string $locale, string $pattern)
            {
                $this->locale  = $locale;
                $this->pattern = $pattern;
            }

            /**
             * FUNCTION: formatMessage()
             *
             * PURPOSE:
             * Replaces positional `{0}`, `{1}` placeholders in localized messages.
             *
             * WHY IT IS REQUIRED:
             * CodeIgniter Language::getLine() formats parameterized strings via this method.
             */
            public static function formatMessage(string $locale, string $pattern, array $values): string|false
            {
                $replacements = [];
                foreach ($values as $key => $val) {
                    $replacements['{' . $key . '}'] = (string) $val;
                }

                return strtr($pattern, $replacements);
            }

            /**
             * FUNCTION: getErrorMessage()
             *
             * PURPOSE:
             * Returns an empty error string for interface parity.
             *
             * WHY IT IS REQUIRED:
             * Language::formatMessage() queries getErrorMessage() on failure.
             */
            public function getErrorMessage(): string
            {
                return '';
            }
        }
    }
}

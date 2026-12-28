<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Pdf;

/**
 * The translated strings of a book, by language, with a fallback to the default
 * language (en) and plural and placeholder helpers. Lookups upper-case the key, so
 * strings are added under upper-case keys.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class BookText
{
    public const DEFAULT_LANGUAGE = 'en';

    /** @var list<string> the language codes setLanguage() accepts */
    protected array $availableLanguages = ['fr', 'en', 'it'];
    protected string $language = self::DEFAULT_LANGUAGE;
    /** @var array<string, array<string, string>> language code => (KEY => text) */
    protected array $data = [];

    /**
     * Replaces the languages setLanguage() accepts.
     *
     * @param list<string> $availableLanguages language codes
     */
    public function setAvailableLanguages(array $availableLanguages): self
    {
        $this->availableLanguages = $availableLanguages;
        return $this;
    }

    /**
     * Adds a language setLanguage() accepts.
     */
    public function addAvailableLanguage(string $availableLanguage): self
    {
        $this->availableLanguages[] = $availableLanguage;
        return $this;
    }

    /**
     * Selects the language get() reads first. An empty or unavailable language selects
     * the default one (en).
     */
    public function setLanguage(string $language): self
    {
        if ($language && in_array($language, $this->availableLanguages)) {
            $this->language = $language;
        } else {
            $this->language = self::DEFAULT_LANGUAGE;
        }

        return $this;
    }

    /**
     * Merges strings into a language's table; a key already there is overwritten.
     *
     * @param array<string, string> $strings upper-case KEY => text (get() upper-cases the key it looks up)
     */
    public function addStrings(string $lang, array $strings): self
    {
        if (!isset($this->data[$lang])) {
            $this->data[$lang] = [];
        }
        $this->data[$lang] = array_merge($this->data[$lang], $strings);
        return $this;
    }

    /**
     * The text of a key in the current language, else in the default language (en).
     * The key is upper-cased first.
     *
     * @return string the text, or the upper-cased key when neither language has it
     */
    public function get(string $k): string
    {
        $k = strtoupper($k);

        if (isset($this->data[$this->language])) {
            if (isset($this->data[$this->language][$k])) {
                return $this->data[$this->language][$k];
            }
        }

        if ($this->language !== self::DEFAULT_LANGUAGE) {
            if (isset($this->data[self::DEFAULT_LANGUAGE])) {
                if (isset($this->data[self::DEFAULT_LANGUAGE][$k])) {
                    return $this->data[self::DEFAULT_LANGUAGE][$k];
                }
            }
        }

        return $k;
    }

    /**
     * The number, a space and the text for that count: key_MORE above 1, key_1 for 1,
     * key_0 for 0 or less (e.g. "3 pages").
     */
    public function plural(string $k, int $num = 0): string
    {
        $num = (int) $num;
        if ($num > 1) {
            return $num . ' ' . $this->get($k . '_MORE');
        }
        if ($num === 1) {
            return $num . ' ' . $this->get($k . '_1');
        }
        return $num . ' ' . $this->get($k . '_0');
    }

    /**
     * The text plural() picks for $num, without the number.
     */
    public function pluralSimple(string $k, int $num = 0): string
    {
        $num = (int) $num;
        if ($num > 1) {
            return $this->get($k . '_MORE');
        }
        if ($num === 1) {
            return $this->get($k . '_1');
        }
        return $this->get($k . '_0');
    }

    /**
     * The text of $k formatted with the extra arguments, like sprintf(). A placeholder
     * is written [[%n:label]], n being the 1-based position of the argument after $k
     * (the label is only a hint for translators); it becomes %n$s. Other sprintf()
     * specifiers in the text are applied too, so a literal % is written %%.
     *
     * @param string $k the key; the values follow as extra arguments
     * @throws \ArgumentCountError when the text has more placeholders than values given
     * @throws \ValueError when the text holds an unknown sprintf() specifier (a lone %)
     */
    public function sprintf(string $k): string
    {
        $args = func_get_args();
        $count = count($args);
        if ($count > 0) {
            $args[0] = $this->get($k);
            $args[0] = preg_replace('/\[\[%([0-9]+):[^\]]*\]\]/', '%\1$s', $args[0]);
            return call_user_func_array('sprintf', $args);
        }
        return '';
    }

    /**
     * Prints what sprintf() builds, [[%n:name]] placeholders included, and returns it
     * (it skipped the placeholders and returned the byte count).
     */
    public function printf(string $k): string
    {
        $text = $this->sprintf(...func_get_args());
        echo $text;

        return $text;
    }
}

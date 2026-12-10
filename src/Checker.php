<?php

namespace CodiceFiscale;

use Normalizer;

/**
 * Codice Fiscale checker.
 *
 * @author davidepastore
 */
class Checker
{
    private $subject;
    private $omocodiaLevel = self::ALL_OMOCODIA_LEVELS;
    private $codiceFiscaleToCheck;
    private $alternativeBelfioreCodes = array();
    private $acceptDroppedDiacritics = false;

    /**
     * Constant to check for all the omocodia levels.
     */
    public const ALL_OMOCODIA_LEVELS = -1;

    /**
     * Checker constructor.
     *
     * @param Subject $subject The subject.
     * @param array $properties Additional properties.
     */
    public function __construct(Subject $subject, $properties = array())
    {
        $this->subject = $subject;

        if (array_key_exists('codiceFiscaleToCheck', $properties)) {
            $this->codiceFiscaleToCheck = $properties['codiceFiscaleToCheck'];
        }

        if (array_key_exists('omocodiaLevel', $properties)) {
            $this->omocodiaLevel = $properties['omocodiaLevel'];
        }

        if (array_key_exists('alternativeBelfioreCodes', $properties)) {
            $this->alternativeBelfioreCodes = (array) $properties['alternativeBelfioreCodes'];
        }

        if (array_key_exists('acceptDroppedDiacritics', $properties)) {
            $this->acceptDroppedDiacritics = (bool) $properties['acceptDroppedDiacritics'];
        }
    }

    /**
     * Check if the given data is ok for the given codice fiscale.
     *
     * The subject's Belfiore code is checked first, then every code given in
     * the "alternativeBelfioreCodes" property (e.g. the code a municipality
     * had before a merger).
     *
     * If the "acceptDroppedDiacritics" property is true, every one of those
     * is also checked with the accented letters removed from the name and
     * surname instead of transliterated (e.g. "Alù" as "AL" instead of "ALU").
     * The official rule transliterates them, but some codici fiscali were
     * issued with those letters dropped, and an issued code stays valid.
     *
     * @return bool True if the codice fiscale is ok, false otherwise.
     */
    public function check()
    {
        foreach ($this->getSubjectsToCheck() as $subject) {
            if ($this->checkSubject($subject)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Yield every subject variant to check, lazily, in order.
     *
     * The given subject is never modified: variants are clones.
     *
     * @return \Generator|Subject[]
     */
    private function getSubjectsToCheck()
    {
        $subjects = array($this->subject);
        foreach ($this->alternativeBelfioreCodes as $belfioreCode) {
            $subject = clone $this->subject;
            $subject->setBelfioreCode($belfioreCode);
            $subjects[] = $subject;
        }

        foreach ($subjects as $subject) {
            yield $subject;
        }

        if ($this->acceptDroppedDiacritics) {
            foreach ($subjects as $subject) {
                $withoutDiacritics = $this->dropDiacritics($subject);
                if ($withoutDiacritics !== null) {
                    yield $withoutDiacritics;
                }
            }
        }
    }

    /**
     * Return a clone of the subject with every non-ASCII character removed
     * from the name and surname, or null if nothing would be removed.
     *
     * @param Subject $subject The subject.
     * @return Subject|null The subject without diacritics, or null.
     */
    private function dropDiacritics(Subject $subject)
    {
        $name = self::removeNonAsciiCharacters($subject->getName());
        $surname = self::removeNonAsciiCharacters($subject->getSurname());
        if ($name === $subject->getName() && $surname === $subject->getSurname()) {
            return null;
        }

        $withoutDiacritics = clone $subject;
        $withoutDiacritics->setName($name);
        $withoutDiacritics->setSurname($surname);

        return $withoutDiacritics;
    }

    /**
     * Remove every non-ASCII character from the given string. The string is
     * first composed (NFC), so that a letter followed by a combining accent
     * is removed as a whole, like its precomposed form.
     *
     * @param string|null $string The string.
     * @return string|null The string without non-ASCII characters.
     */
    private static function removeNonAsciiCharacters($string)
    {
        if ($string === null) {
            return null;
        }

        return preg_replace('/[^\x00-\x7F]/u', '', Normalizer::normalize($string, Normalizer::FORM_C));
    }

    /**
     * Check if the given subject is ok for the codice fiscale to check.
     *
     * @param Subject $subject The subject.
     * @return bool True if the codice fiscale is ok, false otherwise.
     */
    private function checkSubject(Subject $subject)
    {
        $calculator = new Calculator($subject, array(
            'omocodiaLevel' => $this->omocodiaLevel,
        ));
        if ($this->omocodiaLevel == self::ALL_OMOCODIA_LEVELS) {
            $values = $calculator->calculateAllPossibilities();
        } else {
            $values = array($calculator->calculate());
        }

        return in_array($this->codiceFiscaleToCheck, $values);
    }
}

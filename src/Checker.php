<?php

namespace CodiceFiscale;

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
    }

    /**
     * Check if the given data is ok for the given codice fiscale.
     *
     * The subject's Belfiore code is checked first, then every code given in
     * the "alternativeBelfioreCodes" property (e.g. the code a municipality
     * had before a merger).
     *
     * @return bool True if the codice fiscale is ok, false otherwise.
     */
    public function check()
    {
        if ($this->checkSubject($this->subject)) {
            return true;
        }

        foreach ($this->alternativeBelfioreCodes as $belfioreCode) {
            $subject = clone $this->subject;
            $subject->setBelfioreCode($belfioreCode);
            if ($this->checkSubject($subject)) {
                return true;
            }
        }

        return false;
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

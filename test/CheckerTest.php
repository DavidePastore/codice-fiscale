<?php

namespace CodiceFiscale;

/**
 * Test for the Checker class.
 *
 * @author davidepastore
 */
class CheckerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Test for check.
     *
     * @dataProvider checkerProvider
     */
    public function testAllLevels($subject, $codiceFiscaleToCheck, $omocodiaLevel, $expected)
    {
        $checker = new Checker($subject, [
            'codiceFiscaleToCheck' => $codiceFiscaleToCheck,
            'omocodiaLevel' => $omocodiaLevel,
        ]);
        $actual = $checker->check();
        $this->assertEquals($expected, $actual);
    }

    /**
     * The checker provider.
     */
    public function checkerProvider()
    {
        return [
          [
            new Subject(
                [
                'name' => 'Mario',
                'surname' => 'Rossi',
                'birthDate' => '1985-12-10',
                'gender' => 'M',
                'belfioreCode' => 'A562',
                ]
            ),
            'RSSMRA85T10A562S',
            0,
            true,
          ],
          [
            new Subject(
                [
                'name' => 'Mario',
                'surname' => 'Rossi',
                'birthDate' => '1985-12-10',
                'gender' => 'M',
                'belfioreCode' => 'A562',
                ]
            ),
            'RSSMRA85T10A562S',
            2,
            false,
          ],
          [
            new Subject(
                [
                'name' => 'Roberto',
                'surname' => 'Santi',
                'birthDate' => '1963-05-08',
                'gender' => 'M',
                'belfioreCode' => 'H501',
                ]
            ),
            'SNTRRT63E08H50ML',
            Checker::ALL_OMOCODIA_LEVELS,
            true,
          ],
          [
            new Subject(
                [
                'name' => 'Mario',
                'surname' => 'Rossi',
                'birthDate' => '1985-12-10',
                'gender' => 'M',
                'belfioreCode' => 'A562',
                ]
            ),
            'RSSMRAURTMLAR6NZ',
            Checker::ALL_OMOCODIA_LEVELS,
            true,
          ],
          [
            new Subject(
                [
                'name' => "Annalisa",
                'surname' => "Lisà",
                'birthDate' => '1980-04-04',
                'gender' => 'F',
                'belfioreCode' => 'H501',
                ]
            ),
            'LSINLS80D44H501F',
            -1,
            true,
          ],
        ];
    }

    /**
     * Test for check with alternative Belfiore codes (issue #80).
     *
     * @dataProvider alternativeBelfioreCodesProvider
     */
    public function testAlternativeBelfioreCodes($subject, $properties, $expected)
    {
        $checker = new Checker($subject, $properties);
        $this->assertSame($expected, $checker->check());
        // The given subject must not be modified by the check.
        $this->assertSame('M315', $subject->getBelfioreCode());
    }

    /**
     * The alternative Belfiore codes provider.
     *
     * Gravedona (E151) was merged into the new municipality of Gravedona ed
     * Uniti (M315) by Lombardy regional law no. 1 of 10 February 2011.
     * People born in Gravedona before the merger keep E151 in their codice
     * fiscale, people born there after the merger get M315. In both cases the
     * subject is built with the current code, M315.
     */
    public static function alternativeBelfioreCodesProvider()
    {
        return [
          'born before the merger: old code rejected without alternatives' => [
            self::bornBeforeMerger(),
            ['codiceFiscaleToCheck' => 'RSSMRA85T10E151D'],
            false,
          ],
          'born before the merger: old code accepted with alternative' => [
            self::bornBeforeMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => ['E151'],
            ],
            true,
          ],
          'born before the merger: alternative is case insensitive' => [
            self::bornBeforeMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => ['e151'],
            ],
            true,
          ],
          'born before the merger: alternative given as a string' => [
            self::bornBeforeMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => 'E151',
            ],
            true,
          ],
          'born before the merger: old code with omocodia accepted with alternative' => [
            self::bornBeforeMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E1RMH',
              'alternativeBelfioreCodes' => ['A562', 'E151'],
              'omocodiaLevel' => Checker::ALL_OMOCODIA_LEVELS,
            ],
            true,
          ],
          'born before the merger: old code with omocodia rejected at level 0' => [
            self::bornBeforeMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E1RMH',
              'alternativeBelfioreCodes' => ['E151'],
              'omocodiaLevel' => 0,
            ],
            false,
          ],
          'born before the merger: unrelated alternative rejected' => [
            self::bornBeforeMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => ['A562'],
            ],
            false,
          ],
          'born after the merger: new code accepted without alternatives' => [
            self::bornAfterMerger(),
            ['codiceFiscaleToCheck' => 'RSSMRA15C20M315A'],
            true,
          ],
          'born after the merger: new code still accepted with alternative' => [
            self::bornAfterMerger(),
            [
              'codiceFiscaleToCheck' => 'RSSMRA15C20M315A',
              'alternativeBelfioreCodes' => ['E151'],
            ],
            true,
          ],
        ];
    }

    /**
     * A person born in Gravedona in 1985, before the 2011 merger: their
     * codice fiscale contains the old code E151.
     */
    private static function bornBeforeMerger()
    {
        return new Subject(
            [
            'name' => 'Mario',
            'surname' => 'Rossi',
            'birthDate' => '1985-12-10',
            'gender' => 'M',
            'belfioreCode' => 'M315',
            ]
        );
    }

    /**
     * A person born in Gravedona ed Uniti in 2015, after the 2011 merger:
     * their codice fiscale contains the new code M315.
     */
    private static function bornAfterMerger()
    {
        return new Subject(
            [
            'name' => 'Mario',
            'surname' => 'Rossi',
            'birthDate' => '2015-03-20',
            'gender' => 'M',
            'belfioreCode' => 'M315',
            ]
        );
    }

    /**
     * Test for check accepting dropped diacritics (issue #69).
     *
     * @dataProvider acceptDroppedDiacriticsProvider
     */
    public function testAcceptDroppedDiacritics($subject, $properties, $expected)
    {
        $name = $subject->getName();
        $surname = $subject->getSurname();
        $belfioreCode = $subject->getBelfioreCode();

        $checker = new Checker($subject, $properties);
        $this->assertSame($expected, $checker->check());

        // The given subject must not be modified by the check.
        $this->assertSame($name, $subject->getName());
        $this->assertSame($surname, $subject->getSurname());
        $this->assertSame($belfioreCode, $subject->getBelfioreCode());
    }

    /**
     * The accept dropped diacritics provider.
     *
     * The official rule transliterates accented letters ("Alù" -> "ALU" ->
     * LAU), but some codici fiscali were issued with them dropped ("Alù" ->
     * "AL" -> LAX). Issue #69 reports a real one for a person born in 1976.
     */
    public static function acceptDroppedDiacriticsProvider()
    {
        return [
          'official code accepted by default' => [
            self::alu('Mario'),
            ['codiceFiscaleToCheck' => 'LAUMRA76E12H501U'],
            true,
          ],
          'dropped code rejected by default' => [
            self::alu('Mario'),
            ['codiceFiscaleToCheck' => 'LAXMRA76E12H501D'],
            false,
          ],
          'dropped code rejected when the option is false' => [
            self::alu('Mario'),
            [
              'codiceFiscaleToCheck' => 'LAXMRA76E12H501D',
              'acceptDroppedDiacritics' => false,
            ],
            false,
          ],
          'dropped code accepted with the option' => [
            self::alu('Mario'),
            [
              'codiceFiscaleToCheck' => 'LAXMRA76E12H501D',
              'acceptDroppedDiacritics' => true,
            ],
            true,
          ],
          'official code still accepted with the option' => [
            self::alu('Mario'),
            [
              'codiceFiscaleToCheck' => 'LAUMRA76E12H501U',
              'acceptDroppedDiacritics' => true,
            ],
            true,
          ],
          'dropped code accepted with decomposed (NFD) input' => [
            self::alu('Mario', "Alu\u{300}"),
            [
              'codiceFiscaleToCheck' => 'LAXMRA76E12H501D',
              'acceptDroppedDiacritics' => true,
            ],
            true,
          ],
          'dropped code with omocodia accepted with the option' => [
            self::alu('Mario'),
            [
              'codiceFiscaleToCheck' => 'LAXMRA76E12H5LMG',
              'acceptDroppedDiacritics' => true,
              'omocodiaLevel' => Checker::ALL_OMOCODIA_LEVELS,
            ],
            true,
          ],
          'diacritics dropped in both name and surname accepted' => [
            self::alu('Noè'),
            [
              'codiceFiscaleToCheck' => 'LAXNOX76E12H501E',
              'acceptDroppedDiacritics' => true,
            ],
            true,
          ],
          'diacritics dropped in the surname only rejected' => [
            self::alu('Noè'),
            [
              'codiceFiscaleToCheck' => 'LAXNOE76E12H501L',
              'acceptDroppedDiacritics' => true,
            ],
            false,
          ],
          'dropped code accepted with an alternative Belfiore code' => [
            self::alu('Mario'),
            [
              'codiceFiscaleToCheck' => 'LAXMRA76E12F205G',
              'alternativeBelfioreCodes' => ['F205'],
              'acceptDroppedDiacritics' => true,
            ],
            true,
          ],
          'unrelated code rejected with the option' => [
            self::alu('Mario'),
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10A562S',
              'acceptDroppedDiacritics' => true,
            ],
            false,
          ],
        ];
    }

    /**
     * A person with the surname from issue #69, born in Rome in 1976.
     */
    private static function alu($name, $surname = 'Alù')
    {
        return new Subject(
            [
            'name' => $name,
            'surname' => $surname,
            'birthDate' => '1976-05-12',
            'gender' => 'M',
            'belfioreCode' => 'H501',
            ]
        );
    }

    /**
     * Test that the checker rejects an invalid subject with an exception
     * instead of crashing or returning a wrong result (issue #36).
     */
    public function testInvalidSubject()
    {
        $subject = new Subject(
            [
            'name' => 'Mario',
            'surname' => 'Rossi',
            'birthDate' => '1985-12-10',
            'gender' => 'M',
            'belfioreCode' => 'A56',
            ]
        );
        $checker = new Checker($subject, [
            'codiceFiscaleToCheck' => 'RSSMRA85T10A562S',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid subject: the belfioreCode must be a letter followed by 3 digits');
        $checker->check();
    }
}

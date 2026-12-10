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
    public function testAlternativeBelfioreCodes($properties, $expected)
    {
        $subject = self::gravedonaSubject();
        $checker = new Checker($subject, $properties);
        $this->assertSame($expected, $checker->check());
        // The given subject must not be modified by the check.
        $this->assertSame('M315', $subject->getBelfioreCode());
    }

    /**
     * The alternative Belfiore codes provider.
     *
     * Gravedona (E151) merged into Gravedona ed Uniti (M315): people born
     * there before the merger keep E151 in their codice fiscale.
     */
    public static function alternativeBelfioreCodesProvider()
    {
        return [
          'old code rejected without alternatives' => [
            ['codiceFiscaleToCheck' => 'RSSMRA85T10E151D'],
            false,
          ],
          'old code accepted with alternative' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => ['E151'],
            ],
            true,
          ],
          'current code still accepted with alternative' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10M315B',
              'alternativeBelfioreCodes' => ['E151'],
            ],
            true,
          ],
          'alternative is case insensitive' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => ['e151'],
            ],
            true,
          ],
          'alternative given as a string' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => 'E151',
            ],
            true,
          ],
          'old code with omocodia accepted with alternative' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E1RMH',
              'alternativeBelfioreCodes' => ['A562', 'E151'],
              'omocodiaLevel' => Checker::ALL_OMOCODIA_LEVELS,
            ],
            true,
          ],
          'old code with omocodia rejected at level 0' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E1RMH',
              'alternativeBelfioreCodes' => ['E151'],
              'omocodiaLevel' => 0,
            ],
            false,
          ],
          'unrelated alternative rejected' => [
            [
              'codiceFiscaleToCheck' => 'RSSMRA85T10E151D',
              'alternativeBelfioreCodes' => ['A562'],
            ],
            false,
          ],
        ];
    }

    private static function gravedonaSubject()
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
}

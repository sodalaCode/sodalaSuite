<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\system\template\plugin\TimeFunctionTemplatePlugin;
use wcf\system\template\TemplateEngine;

final class TimeFunctionTemplatePluginTest extends TestCase
{
    protected function tearDown(): void
    {
        Environment::reset();
    }

    public function testLanguageAndTimeZoneOfTheUserAreUsed(): void
    {
        // The combinations are repeated in order to detect a mix-up of cached formatters.
        for ($i = 0; $i < 2; $i++) {
            foreach (['de' => 'de_DE', 'en' => 'en_US', 'ar' => 'ar'] as $languageCode => $locale) {
                foreach (['UTC', 'Europe/Berlin', 'Asia/Kolkata'] as $timezone) {
                    Environment::setLanguage($languageCode, $locale);
                    Environment::setUser(['timezone' => $timezone]);

                    // During summer time, during winter time and before 1970.
                    foreach ([1_720_000_000, 1_700_000_000, -100_000_000] as $timestamp) {
                        $time = (new \DateTimeImmutable("@{$timestamp}"))->setTimezone(new \DateTimeZone($timezone));

                        $this->assertSame(
                            \IntlDateFormatter::formatObject(
                                $time,
                                [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE],
                                $locale
                            ),
                            $this->execute($timestamp, 'plainDate')
                        );
                        $this->assertSame(
                            \IntlDateFormatter::formatObject(
                                $time,
                                [\IntlDateFormatter::LONG, \IntlDateFormatter::SHORT],
                                $locale
                            ),
                            $this->execute($timestamp, 'plainTime')
                        );
                    }
                }
            }
        }
    }

    public function testInteractiveTime(): void
    {
        $this->assertSame(
            '<woltlab-core-date-time date="2023-11-14T22:13:20+00:00">'
                . $this->execute(1_700_000_000, 'plainTime') . '</woltlab-core-date-time>',
            $this->execute(1_700_000_000, 'interactive')
        );
    }

    private function execute(int $timestamp, string $type): string
    {
        return (new TimeFunctionTemplatePlugin())->execute(
            ['time' => $timestamp, 'type' => $type],
            Environment::create(TemplateEngine::class)
        );
    }
}

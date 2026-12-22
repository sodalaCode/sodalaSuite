<?php

namespace tests\structure;

use tests\TestCase;
use wcf\system\io\Tar;

use const tests\REPOSITORY_DIR;

/**
 * Checks the files that are only evaluated during the installation or an update.
 */
final class PackageTest extends TestCase
{
    /**
     * Violations that also exist in the upstream version and are ignored by the installation.
     */
    private const KNOWN_XML_ERRORS = [
        "de.xml: Element '{http://www.woltlab.com}category': Missing child element(s). "
            . "Expected is ( {http://www.woltlab.com}item ).",
        "en.xml: Element '{http://www.woltlab.com}category': Missing child element(s). "
            . "Expected is ( {http://www.woltlab.com}item ).",
        "option.xml: Element '{http://www.woltlab.com}category': This element is not expected.",
        "userMenu.xml: Element '{http://www.woltlab.com}iconclassname', attribute 'solid': "
            . "The attribute 'solid' is not allowed.",
    ];

    public function testXmlFilesMatchTheirSchema(): void
    {
        $files = [
            ...\glob(REPOSITORY_DIR . 'com.woltlab.wcf/*.xml'),
            ...\glob(REPOSITORY_DIR . 'wcfsetup/install/lang/*.xml'),
        ];

        $errors = [];
        foreach ($files as $file) {
            $document = $this->load($file);
            $schemaLocation = $document->documentElement->getAttributeNS(
                'http://www.w3.org/2001/XMLSchema-instance',
                'schemaLocation'
            );

            \libxml_use_internal_errors(true);
            $document->schemaValidate(REPOSITORY_DIR . 'XSD/' . \basename($schemaLocation));
            foreach (\libxml_get_errors() as $error) {
                $errors[] = \basename($file) . ': ' . \trim($error->message);
            }
            \libxml_clear_errors();
            \libxml_use_internal_errors(false);
        }

        $this->assertNoProblems(\array_diff($errors, self::KNOWN_XML_ERRORS), 'The schema is violated');
    }

    public function testReferencedClassesExist(): void
    {
        $problems = [];
        foreach (\glob(REPOSITORY_DIR . 'com.woltlab.wcf/*.xml') as $file) {
            $nodes = (new \DOMXPath($this->load($file)))
                ->query('/*/*[local-name() != "delete"]//text() | /*/*[local-name() != "delete"]//@*');
            foreach ($nodes as $node) {
                $className = \trim($node->nodeValue);
                if (
                    \preg_match('~^\\\\?wcf(\\\\\w+)+$~', $className)
                    && !\class_exists($className)
                    && !\interface_exists($className)
                ) {
                    $problems[] = \basename($file) . ': ' . $className;
                }
            }
        }

        $this->assertNoProblems($problems, 'Unknown classes');
    }

    public function testLanguagesContainTheSamePhrases(): void
    {
        $phrases = [];
        foreach (['de', 'en'] as $languageCode) {
            $items = (new \DOMXPath($this->load(REPOSITORY_DIR . "wcfsetup/install/lang/{$languageCode}.xml")))
                ->query('/*/*[local-name() = "import"]//*[local-name() = "item"]/@name');
            foreach ($items as $item) {
                $phrases[$languageCode][$item->nodeValue] = $item->nodeValue;
            }
        }

        $this->assertNoProblems(\array_diff_key($phrases['de'], $phrases['en']), 'Missing in `en.xml`');
        $this->assertNoProblems(\array_diff_key($phrases['en'], $phrases['de']), 'Missing in `de.xml`');
    }

    /**
     * These archives contain copies of files that are required early during an update.
     */
    public function testArchivesContainTheCurrentFiles(): void
    {
        foreach (\glob(REPOSITORY_DIR . 'com.woltlab.wcf/files_*.tar') as $archive) {
            $tar = new Tar($archive);
            $files = \array_column(
                \array_filter($tar->getContentList(), static fn(array $file) => $file['type'] === 'file'),
                'filename'
            );
            $outdated = \array_filter(
                $files,
                static fn(string $file) => !\is_file(WCF_DIR . $file)
                    || \file_get_contents(WCF_DIR . $file) !== $tar->extractToString($file)
            );

            $this->assertNoProblems($outdated, \sprintf(
                'Outdated files, run `tar cf com.woltlab.wcf/%s -C wcfsetup/install/files %s`',
                \basename($archive),
                \implode(' ', $files)
            ));
        }
    }

    private function load(string $file): \DOMDocument
    {
        $document = new \DOMDocument();
        $this->assertTrue($document->load($file, \LIBXML_NONET), $file);

        return $document;
    }
}

<?php

namespace App\Services\Rec\DocumentGenerators;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class DocxTemplateFiller
{
    /**
     * @param  array<string, string|null>  $replacements
     */
    public function fillToString(string $templatePath, array $replacements): string
    {
        if (! is_file($templatePath)) {
            throw new RuntimeException('The DOCX template file does not exist.');
        }

        $workingPath = tempnam(sys_get_temp_dir(), 'rec-docx-');

        if ($workingPath === false) {
            throw new RuntimeException('Unable to create a temporary DOCX file.');
        }

        copy($templatePath, $workingPath);

        $archive = new ZipArchive;

        if ($archive->open($workingPath) !== true) {
            @unlink($workingPath);

            throw new RuntimeException('Unable to open the DOCX template.');
        }

        try {
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $entryName = $archive->getNameIndex($index);

                if (! is_string($entryName) || ! $this->isWordXmlEntry($entryName)) {
                    continue;
                }

                $xml = $archive->getFromName($entryName);

                if (! is_string($xml)) {
                    continue;
                }

                $filledXml = $this->replacePlaceholders($xml, $replacements);

                if ($filledXml !== $xml) {
                    $archive->addFromString($entryName, $filledXml);
                }
            }
        } finally {
            $archive->close();
        }

        $contents = file_get_contents($workingPath);
        @unlink($workingPath);

        if (! is_string($contents)) {
            throw new RuntimeException('Unable to read the generated DOCX file.');
        }

        return $contents;
    }

    private function isWordXmlEntry(string $entryName): bool
    {
        return str_starts_with($entryName, 'word/')
            && str_ends_with($entryName, '.xml')
            && ! str_contains($entryName, '/_rels/');
    }

    /**
     * @param  array<string, string|null>  $replacements
     */
    private function replacePlaceholders(string $xml, array $replacements): string
    {
        $document = new DOMDocument;
        $document->preserveWhiteSpace = true;
        $document->formatOutput = false;

        if (! $document->loadXML($xml)) {
            return $xml;
        }

        $xpath = new DOMXPath($document);

        foreach ($replacements as $key => $value) {
            $this->replaceTextAcrossRuns($xpath, '<<'.$key.'>>', $this->normalizeValue($value));
        }

        return $document->saveXML() ?: $xml;
    }

    private function replaceTextAcrossRuns(DOMXPath $xpath, string $placeholder, string $replacement): void
    {
        while (true) {
            $segments = [];
            $fullText = '';

            /** @var DOMElement $node */
            foreach ($xpath->query('//*[local-name() = "t"]') ?: [] as $node) {
                $start = strlen($fullText);
                $text = $node->textContent;
                $fullText .= $text;
                $segments[] = [
                    'node' => $node,
                    'start' => $start,
                    'end' => $start + strlen($text),
                ];
            }

            $position = strpos($fullText, $placeholder);

            if ($position === false) {
                return;
            }

            $endPosition = $position + strlen($placeholder);
            $affectedSegments = array_values(array_filter(
                $segments,
                fn (array $segment): bool => $segment['end'] > $position && $segment['start'] < $endPosition,
            ));

            if ($affectedSegments === []) {
                return;
            }

            foreach ($affectedSegments as $index => $segment) {
                /** @var DOMElement $node */
                $node = $segment['node'];
                $text = $node->textContent;
                $prefix = $segment['start'] < $position
                    ? substr($text, 0, $position - $segment['start'])
                    : '';
                $suffix = $segment['end'] > $endPosition
                    ? substr($text, $endPosition - $segment['start'])
                    : '';

                if ($index === 0) {
                    $node->nodeValue = $prefix.$replacement.(count($affectedSegments) === 1 ? $suffix : '');

                    continue;
                }

                $node->nodeValue = $index === array_key_last($affectedSegments) ? $suffix : '';
            }
        }
    }

    private function normalizeValue(?string $value): string
    {
        return str_replace(["\r\n", "\r", "\n"], "\n", trim((string) $value));
    }
}

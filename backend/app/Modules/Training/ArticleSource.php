<?php

namespace App\Modules\Training;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class ArticleSource
{
    private const LONG = 800;

    private const MAX = 2000;

    /** Openly licensed or public-domain sites that keep old versions => search filter */
    private const LIBRARY = [
        'en.wikipedia.org' => 'incategory:"Good articles"',
        'en.wikinews.org' => 'incategory:"Published"',
        'en.wikisource.org' => 'intitle:Chapter -intitle:Statutes -intitle:Act -intitle:Law',
    ];

    private function wiki(string $host, array $query): array
    {
        try {
            return Http::withoutRedirecting()->withUserAgent('local-text-tool/1.0')->timeout(15)->retry(3, 5000, throw: false)
                ->get("https://$host/w/api.php", $query + ['format' => 'json', 'formatversion' => 2])->json() ?? [];
        } catch (ConnectionException) {
            return [];
        }
    }

    /**
     * Reads each page as it stood at the end of 2018, before AI writing was common.
     *
     * @return iterable<string, string> permanent revision URL => passage
     */
    public function library(string $topic, array $used): iterable
    {
        $queues = [];
        foreach (self::LIBRARY as $host => $filter) {
            $found = $this->wiki($host, ['action' => 'query', 'list' => 'search', 'srsearch' => trim("$filter $topic"), 'srlimit' => 200, 'srsort' => $topic === '' ? 'random' : 'relevance']);
            $queues[$host] = $found['query']['search'] ?? [];
        }
        while ($queues = array_filter($queues)) {
            foreach (array_keys($queues) as $host) {
                $page = array_shift($queues[$host]);
                $url = "https://$host/w/index.php?title=".rawurlencode(str_replace(' ', '_', $page['title'])).'&oldid=';
                if (mb_strlen($url) > 230 || collect($used)->contains(fn (string $old): bool => str_starts_with($old, $url))) {
                    continue;
                }
                $old = $this->wiki($host, ['action' => 'query', 'prop' => 'revisions', 'pageids' => $page['pageid'], 'rvlimit' => 1, 'rvstart' => '2018-12-31T23:59:59Z', 'rvdir' => 'older', 'rvprop' => 'ids']);
                $revision = $old['query']['pages'][0]['revisions'][0]['revid'] ?? null;
                if (! $revision) {
                    continue;
                }
                $html = $this->wiki($host, ['action' => 'parse', 'oldid' => $revision, 'prop' => 'text'])['parse']['text'] ?? '';
                $text = $this->passages($this->paragraphs($html))[0] ?? '';
                if (mb_strlen($text) >= self::LONG) {
                    yield $url.$revision => $text;
                }
            }
        }
    }

    private function paragraphs(string $html): string
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        foreach (iterator_to_array($xpath->query('//style | //script | //sup | //table | //*[contains(@class, "pagenum")]')) as $node) {
            $node->parentNode?->removeChild($node);
        }

        return collect($xpath->query('//p'))->map(fn (\DOMNode $p): string => Str::squish($p->textContent))->implode("\n\n");
    }

    /** @return list<string> */
    public function document(UploadedFile $file): array
    {
        if (strtolower($file->getClientOriginalExtension()) === 'pdf') {
            $result = Process::timeout(30)->run(['pdftotext', '-enc', 'UTF-8', $file->getRealPath(), '-']);
            abort_if($result->exitCode() === 127, 503, 'PDF reading needs pdftotext. Install poppler-utils.');
            abort_unless($result->successful(), 422, 'This PDF could not be read. It may be damaged or password protected.');
            $text = $result->output();
        } else {
            $text = $file->get();
            $text = mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        return $this->passages($text);
    }

    /**
     * Joins neighbouring paragraphs into long passages, so training sees how ideas connect.
     *
     * @return list<string>
     */
    public function passages(string $text): array
    {
        $found = [];
        $passage = '';
        foreach ($this->clean($text) as $paragraph) {
            if ($passage !== '' && mb_strlen($passage) + mb_strlen($paragraph) > self::MAX - 2) {
                $found[] = $passage;
                $passage = '';
            }
            $passage = ltrim("$passage\n\n$paragraph");
        }
        $found[] = $passage;
        $long = array_values(array_filter($found, fn (string $p): bool => mb_strlen($p) >= self::LONG));

        // A short document still gives its one passage.
        return $long ?: array_slice(array_filter($found), 0, 1);
    }

    /** @return list<string> whole paragraphs without headings, fragments or notices */
    private function clean(string $text): array
    {
        $found = [];
        foreach (preg_split('/\R[ \t]*\R|\f/u', $text) as $block) {
            $lines = array_map(Str::squish(...), preg_split('/\R/u', trim($block)));
            $width = max(array_map(mb_strlen(...), $lines));
            $paragraph = '';
            foreach ($lines as $i => $line) {
                $paragraph .= ' '.$line;
                // A short line is a heading or the end of a paragraph.
                if (mb_strlen($line) >= 0.6 * $width && $i < count($lines) - 1) {
                    continue;
                }
                // Keep whole sentences and skip page furniture, legal notices, formulas and emptied brackets.
                if (preg_match('/^["“‘\']?(?!\p{Ll})\p{L}.{118,1990}[.!?।。]["”’)]?(?=\s|$)/u', trim($paragraph), $match)
                    && ! preg_match('/[\p{Cc}©@{}\\\\]|\.{4}|\(\s*[;,)]|https?:|copyright|all rights reserved|Project Gutenberg|Template:/iu', $match[0])) {
                    $found[] = $match[0];
                }
                $paragraph = '';
            }
        }

        return array_values(array_unique($found));
    }
}

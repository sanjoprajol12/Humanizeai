<?php

namespace App\Modules\Training;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ArticleSource
{
    public const PAGES = ['oceanblue', 'tides', 'oceanwater', 'coral', 'currents', 'waves', 'iceberg', 'eutrophication', 'oceanfreeze', 'tsunami', 'whykelp', 'estuary', 'salinity', 'upwelling', 'seagrass', 'tidepool', 'oceanacidification', 'oceanfloor', 'sargassosea', 'mangroves'];

    public function url(string $slug): string
    {
        throw_unless(in_array($slug, self::PAGES, true), \InvalidArgumentException::class);

        return "https://oceanservice.noaa.gov/facts/$slug.html";
    }

    public function read(string $slug): ?string
    {
        $response = Http::withoutRedirecting()->timeout(15)->get($this->url($slug));
        if (! $response->ok() || ! $response->body()) {
            return null;
        }
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$response->body(), LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//h1/following::p[not(ancestor::figure or ancestor::footer or ancestor::aside or ancestor::nav or ancestor::figcaption or ancestor::small)]') as $p) {
            $text = Str::squish($p->textContent);
            if (mb_strlen($text) >= 120 && mb_strlen($text) <= 550 && ! preg_match('/[©@]|copyright|permission|Last updated|https?:|NOAA|web site|website/i', $text)) {
                return $text;
            }
        }

        return null;
    }
}

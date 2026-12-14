<?php

namespace App\Services;

use DateTimeImmutable;

/**
 * Izvelk abonementa datus (nosaukums, summa, nākamais maksājums)
 * no pārsūtīta apstiprinājuma e-pasta teksta.
 */
class SubscriptionEmailParser
{
    // Pazīstami pakalpojumi: domēna daļa => attēlojamais nosaukums
    private const KNOWN = [
        'netflix' => 'Netflix',
        'spotify' => 'Spotify',
        'youtube' => 'YouTube',
        'disneyplus' => 'Disney+',
        'disney' => 'Disney+',
        'hbomax' => 'HBO Max',
        'max' => 'Max',
        'primevideo' => 'Prime Video',
        'amazon' => 'Amazon',
        'apple' => 'Apple',
        'icloud' => 'iCloud',
        'google' => 'Google',
        'microsoft' => 'Microsoft',
        'adobe' => 'Adobe',
        'dropbox' => 'Dropbox',
        'canva' => 'Canva',
        'notion' => 'Notion',
        'openai' => 'OpenAI',
        'github' => 'GitHub',
        'strava' => 'Strava',
        'duolingo' => 'Duolingo',
        'audible' => 'Audible',
        'linkedin' => 'LinkedIn',
        'deezer' => 'Deezer',
        'tidal' => 'Tidal',
        'viaplay' => 'Viaplay',
        'bolt' => 'Bolt',
        'tet' => 'Tet',
        'lmt' => 'LMT',
        'bite' => 'Bite',
    ];

    // Domēna daļas, kuras nav pakalpojuma nosaukums
    private const GENERIC_LABELS = [
        'mail', 'mailer', 'email', 'e', 'info', 'account', 'accounts',
        'billing', 'noreply', 'no-reply', 'notifications', 'notification',
        'news', 'send', 'smtp', 'm', 'mg', 'em',
    ];

    public function parse(
        string $subject,
        string $from,
        string $body,
        ?DateTimeImmutable $today = null
    ): array {
        $today ??= new DateTimeImmutable('today');

        $text = $this->toText($body);
        [$origFrom, $origSubject, $text] = $this->unwrapForward($text);

        $sender = $origFrom ?? $from;
        $title = $origSubject ?? $subject;

        $name = $this->nameFromLineItem($text)
            ?? ($origFrom === null ? $this->nameFromText($title . "\n" . $text) : null)
            ?? $this->nameFromSender($sender)
            ?? $this->nameFromSubject($title);

        return [
            'name' => $name,
            'amount' => $this->findAmount($text),
            'next_payment' => $this->findDate($text, $today),
            'sender' => $this->emailOf($sender),
        ];
    }

    // ---- teksta sagatavošana ----

    private function toText(string $body): string
    {
        if (preg_match('/<\s*(html|body|div|p|br|table|td|span)\b/i', $body)) {
            $body = preg_replace('/<(style|script)\b.*?<\/\1>/is', ' ', $body);
            $body = preg_replace('/<\s*br\s*\/?>|<\/(p|div|tr|li|h[1-6])>|<\/t[dh]>/i', "\n", $body);
            $body = strip_tags($body);
        }
        $body = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $body = str_replace(["\xC2\xA0", "\r\n", "\r"], [' ', "\n", "\n"], $body);
        $body = preg_replace('/[ \t]+/', ' ', $body);
        $body = preg_replace('/\n\s*\n+/', "\n\n", $body);

        return trim($body);
    }

    // Ja ziņa ir pārsūtīta, atdala sākotnējā sūtītāja un tēmas rindas
    private function unwrapForward(string $text): array
    {
        $marker = '/-{3,}\s*(?:Forwarded message|Pārsūtītā ziņa|Pārsūtīta ziņa|Pārsūtītais ziņojums)[^\n]*\n'
            . '|Begin forwarded message:\s*\n/iu';

        if (preg_match($marker, $text, $m, PREG_OFFSET_CAPTURE)) {
            $after = substr($text, $m[0][1] + strlen($m[0][0]));
        } elseif (preg_match('/^(?:From|No):.*\n(?:.*\n){0,5}?(?:Subject|Tēma|Temats):/imu', $text, $m, PREG_OFFSET_CAPTURE)) {
            $after = substr($text, $m[0][1]);
        } else {
            return [null, null, $text];
        }

        $lines = preg_split('/\n/', $after);
        $i = 0;
        while ($i < count($lines) && trim($lines[$i]) === '') {
            $i++;
        }

        $from = null;
        $subject = null;
        $label = '/^\s*(From|No|Subject|Tēma|Temats|Date|Datums|Sent|To|Kam|Cc|Reply-To)\s*:\s*(.*)$/iu';

        while ($i < count($lines) && preg_match($label, $lines[$i], $h)) {
            $key = mb_strtolower($h[1]);
            if (in_array($key, ['from', 'no'], true)) {
                $from = trim($h[2]);
            } elseif (in_array($key, ['subject', 'tēma', 'temats'], true)) {
                $subject = trim($h[2]);
            }
            $i++;
        }

        return [$from, $subject, trim(implode("\n", array_slice($lines, $i)))];
    }

    // ---- nosaukums ----

    private function emailOf(string $sender): ?string
    {
        if (preg_match('/<([^>]+)>/', $sender, $m)) {
            return strtolower(trim($m[1]));
        }
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $sender, $m)) {
            return strtolower($m[0]);
        }

        return null;
    }

    private function nameFromSender(string $sender): ?string
    {
        $email = $this->emailOf($sender);
        $display = $this->cleanDisplayName($sender);

        if ($email) {
            $labels = explode('.', substr(strrchr($email, '@'), 1));
            foreach ($labels as $label) {
                if (isset(self::KNOWN[$label])) {
                    return self::KNOWN[$label];
                }
            }
        }

        $display = $this->cleanDisplayName(preg_replace(
            '/\b(team|support|billing|receipts?|notifications?|no[- ]?reply|noreply|info)\b/iu',
            '',
            $display
        ));
        if ($display !== '' && !str_contains($display, '@')) {
            return mb_substr($display, 0, 60);
        }

        if ($email) {
            $labels = explode('.', substr(strrchr($email, '@'), 1));
            array_pop($labels); // augšlīmeņa domēns
            while ($labels && in_array(end($labels), self::GENERIC_LABELS, true)) {
                array_pop($labels);
            }
            if ($labels) {
                return ucfirst(end($labels));
            }
        }

        return null;
    }

    // Sūtītāja vārds bez <adreses>, pēdiņām un juridiskajiem piedēkļiem (Limited, Inc...)
    private function cleanDisplayName(string $value): string
    {
        $value = preg_replace('/<[^>]*>?/', ' ', $value);
        $value = trim($value, " \t\"'<>,");

        do {
            $before = $value;
            $value = trim(preg_replace(
                '/[\s,]+(?:ireland|limited|ltd|inc|llc|gmbh|sia|pbc|plc|bv|ab|oy|as)\.?$/iu',
                '',
                $value
            ), " \t\"',");
        } while ($value !== $before && $value !== '');

        return $value;
    }

    // Čeku pozīcija, piemēram, "Dec 7, 2026-Jan 7, 2027 Claude Pro Qty 1 EUR18.00"
    private function nameFromLineItem(string $text): ?string
    {
        if (!preg_match('/(.{1,80}?)\s+Qty\s*\d+/su', $text, $m)) {
            return null;
        }

        $before = trim($m[1]);
        if (preg_match('/^.*\b(?:19|20)\d{2}\s+(.+)$/su', $before, $y)) {
            $before = trim($y[1]);
        } else {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $before))));
            $before = $lines ? end($lines) : '';
        }

        $lines = array_values(array_filter(array_map('trim', explode("\n", $before))));
        $before = $lines ? end($lines) : '';

        if ($before === '' || mb_strlen($before) < 2 || mb_strlen($before) > 40
            || preg_match('/[€$£@]|^\d+$/u', $before)) {
            return null;
        }

        return $before;
    }

    // Ja sūtītājs nav zināms, meklē pazīstamu pakalpojuma nosaukumu pašā tekstā
    private function nameFromText(string $text): ?string
    {
        $bestPos = null;
        $bestName = null;

        foreach (self::KNOWN as $key => $display) {
            if (strlen($key) < 5) {
                continue;
            }
            if (preg_match('/\b' . preg_quote($key, '/') . '\b/iu', $text, $m, PREG_OFFSET_CAPTURE)) {
                if ($bestPos === null || $m[0][1] < $bestPos) {
                    $bestPos = $m[0][1];
                    $bestName = $display;
                }
            }
        }

        return $bestName;
    }

    private function nameFromSubject(string $subject): string
    {
        $subject = trim(preg_replace('/^\s*((fwd?|re|pārs)\s*:\s*)+/iu', '', $subject));

        return $subject !== '' ? mb_substr($subject, 0, 60) : 'Abonements';
    }

    // ---- summa ----

    // Vispirms meklē eiro summas, un tikai ja to nav, dolārus/mārciņas (skaitlis tiek saglabāts bez pārrēķina)
    private function findAmount(string $text): ?float
    {
        return $this->findAmountIn($text, '€|\bEUR\b', '\beuro?\b')
            ?? $this->findAmountIn($text, '\$|\bUSD\b|£|\bGBP\b', '');
    }

    private function findAmountIn(string $text, string $symbols, string $words): ?float
    {
        $num = '\d+(?:[.,]\d{3})*(?:[.,]\d{1,2})?';
        $after = $words === '' ? $symbols : $symbols . '|' . $words;
        $pattern = '/(?:(?:' . $symbols . ')\s*(' . $num . ')|(' . $num . ')\s*(?:' . $after . '))/iu';

        if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $best = null;
        $bestScore = -99;
        $prevEnd = 0;

        foreach ($matches as $m) {
            $start = $m[0][1];
            $labelFrom = max($prevEnd, $start - 50);
            $tail = rtrim(strtolower(substr($text, $labelFrom, $start - $labelFrom)), " \t\n:-");
            $prevEnd = $start + strlen($m[0][0]);

            $raw = ($m[1][1] ?? -1) >= 0 && $m[1][0] !== '' ? $m[1][0] : ($m[2][0] ?? '');
            $pos = $m[0][1];
            $value = $this->normalizeNumber($raw);
            if ($value <= 0 || $value > 10000) {
                continue;
            }

            $lineStart = strrpos(substr($text, 0, $pos), "\n");
            $lineStart = $lineStart === false ? 0 : $lineStart + 1;
            $prevStart = $lineStart > 1 ? strrpos(substr($text, 0, $lineStart - 1), "\n") : false;
            $prevStart = $prevStart === false ? 0 : $prevStart + 1;
            $line = substr($text, $lineStart, $pos - $lineStart);
            $context = strtolower(substr($text, $prevStart, $pos - $prevStart));

            $score = 0;
            if (preg_match('/(?<!sub)(total|kopā|summa|apmaksai|amount|charged|price|cena)/iu', $context)) {
                $score += 2;
            }
            if (preg_match('/(plan|subscription|abonement|renew|atjauno|billing|membership)/iu', $context)) {
                $score += 1;
            }
            if (preg_match('/^\s*(vat|pvn|tax|nodok)/iu', $line)) {
                $score -= 3;
            }
            if (preg_match('/(discount|atlaide|saved|save)/iu', $context)) {
                $score -= 2;
            }

            // Tiešā zīmīte tieši pirms summas (tikai kopš iepriekšējās summas)
            if (preg_match('/(?:excl(?:uding|\.)?\s+(?:tax|vat)|before\s+(?:tax|vat)|bez\s+pvn|sub\s?total|starpsumma)$/iu', $tail)) {
                $score -= 2;
            } elseif (preg_match('/\b(?:vat|pvn|tax|nodok\w*)\b/iu', $tail)) {
                $score -= 3;
            } elseif (preg_match('/(?:amount paid|total paid|paid|amount due|total due|amount charged|total charged|charged|apmaksāts|apmaksai|kopā)$/iu', $tail)) {
                $score += 4;
            } elseif (preg_match('/\btotal$/iu', $tail)) {
                $score += 3;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $value;
            }
        }

        return $best;
    }

    private function normalizeNumber(string $s): float
    {
        if (preg_match('/^(.*)[.,](\d{1,2})$/', $s, $m)) {
            $int = preg_replace('/[.,]/', '', $m[1]);

            return (float) ($int . '.' . $m[2]);
        }

        return (float) preg_replace('/[.,]/', '', $s);
    }

    // ---- datums ----

    private function findDate(string $text, DateTimeImmutable $today): ?string
    {
        $candidates = [];

        $patterns = [
            // 10.01.2027, 10/01/2027, 10-01-2027
            ['/\b(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})\b/',
                fn ($m) => (int) $m[2] > 12 ? [$m[3], $m[1], $m[2]] : [$m[3], $m[2], $m[1]]],
            // 2027-01-10
            ['/\b(\d{4})-(\d{2})-(\d{2})\b/', fn ($m) => [$m[1], $m[2], $m[3]]],
            // 10 January 2027, 10. janvāris 2027
            ['/\b(\d{1,2})(?:st|nd|rd|th)?\.?\s+(\p{L}{3,12})\.?,?\s+(\d{4})\b/u',
                fn ($m) => [$m[3], $this->month($m[2]), $m[1]]],
            // 2027. gada 10. janvārī
            ['/\b(\d{4})\.\s*gada\s+(\d{1,2})\.\s*(\p{L}{3,12})/u',
                fn ($m) => [$m[1], $this->month($m[3]), $m[2]]],
            // January 10, 2027
            ['/\b(\p{L}{3,12})\.?\s+(\d{1,2})(?:st|nd|rd|th)?,?\s+(\d{4})\b/u',
                fn ($m) => [$m[3], $this->month($m[1]), $m[2]]],
        ];

        foreach ($patterns as [$regex, $map]) {
            if (!preg_match_all($regex, $text, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($all as $m) {
                $plain = array_map(fn ($x) => $x[0], $m);
                [$y, $mo, $d] = $map($plain);
                if (!$mo || !checkdate((int) $mo, (int) $d, (int) $y)) {
                    continue;
                }
                $date = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $mo, $d));
                if ($date <= $today) {
                    continue;
                }
                $candidates[] = ['pos' => $m[0][1], 'date' => $date];
            }
        }

        if (!$candidates) {
            return null;
        }

        usort($candidates, fn ($a, $b) => $a['pos'] <=> $b['pos']);

        $keywords = '/(next (?:billing|payment|charge)|renew|will be charged|billed on|charged on|'
            . 'nākamais maksājums|nākamā maksājuma|norakst|atjauno|līdz|until|due|termiņš|date of next)/iu';

        foreach ($candidates as $c) {
            $context = substr($text, max(0, $c['pos'] - 100), min(100, $c['pos']));
            if (preg_match($keywords, $context)) {
                return $c['date']->format('Y-m-d');
            }
        }

        return $candidates[0]['date']->format('Y-m-d');
    }

    private function month(string $word): ?int
    {
        $w = mb_strtolower($word);
        $w = strtr($w, ['ā' => 'a', 'ē' => 'e', 'ī' => 'i', 'ū' => 'u', 'š' => 's', 'ž' => 'z', 'č' => 'c']);
        $map = [
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mai' => 5, 'may' => 5,
            'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10,
            'nov' => 11, 'dec' => 12,
        ];

        return $map[substr($w, 0, 3)] ?? null;
    }
}

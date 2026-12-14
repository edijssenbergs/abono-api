<?php

namespace Tests\Unit;

use App\Services\SubscriptionEmailParser;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SubscriptionEmailParserTest extends TestCase
{
    private function parse(string $subject, string $from, array $lines): array
    {
        return (new SubscriptionEmailParser())->parse(
            $subject,
            $from,
            implode("\n", $lines),
            new DateTimeImmutable('2026-12-14')
        );
    }

    public function test_forwarded_netflix_email(): void
    {
        $r = $this->parse('Fwd: Your Netflix membership', 'me@gmail.com', [
            '---------- Forwarded message ---------',
            'From: Netflix <info@account.netflix.com>',
            'Date: Mon, 14 Dec 2026 at 09:00',
            'Subject: Your Netflix membership',
            'To: <me@gmail.com>',
            '',
            'Your membership has been renewed.',
            'Plan: Standard',
            'Subtotal: €10.74',
            'VAT (21%): €2.25',
            'Total: €12.99',
            'Your next billing date is 14 January 2027.',
        ]);

        $this->assertSame('Netflix', $r['name']);
        $this->assertSame(12.99, $r['amount']);
        $this->assertSame('2027-01-14', $r['next_payment']);
    }

    public function test_slash_date_and_eur_suffix(): void
    {
        $r = $this->parse('Fwd: Receipt', 'me@gmail.com', [
            '---------- Forwarded message ---------',
            'From: Spotify <no-reply@spotify.com>',
            'Subject: Your receipt from Spotify',
            '',
            'Amount charged: 11,99 EUR',
            'Next payment: 13/01/2027',
        ]);

        $this->assertSame('Spotify', $r['name']);
        $this->assertSame(11.99, $r['amount']);
        $this->assertSame('2027-01-13', $r['next_payment']);
    }

    public function test_latvian_forward_with_unknown_sender(): void
    {
        $r = $this->parse('Pārs: Jūsu abonements', 'me@gmail.com', [
            '---------- Pārsūtītā ziņa ---------',
            'No: SportaKlubs <no-reply@sportaklubs.lv>',
            'Tēma: Jūsu abonements',
            'Kam: <me@gmail.com>',
            '',
            'Jūsu abonements "Gym" (12,99 €) tiks norakstīts 10.01.2027.',
        ]);

        $this->assertSame('SportaKlubs', $r['name']);
        $this->assertSame(12.99, $r['amount']);
        $this->assertSame('2027-01-10', $r['next_payment']);
    }

    public function test_html_email(): void
    {
        $r = $this->parse('Fwd: Your subscription', 'me@gmail.com', [
            '<html><body>',
            '<p>---------- Forwarded message ---------<br>From: Canva &lt;billing@mail.canva.com&gt;<br>Subject: Your Canva Pro receipt<br>To: me@gmail.com<br></p>',
            '<table><tr><td>Canva Pro</td></tr><tr><td>Total</td><td>€ 9,99</td></tr></table>',
            '<p>Next billing date: Jan 5, 2027</p>',
            '</body></html>',
        ]);

        $this->assertSame('Canva', $r['name']);
        $this->assertSame(9.99, $r['amount']);
        $this->assertSame('2027-01-05', $r['next_payment']);
    }

    public function test_latvian_long_date_format(): void
    {
        $r = $this->parse('Rēķins', 'Tet <info@tet.lv>', [
            'Maksājums €15,50. Nākamais maksājums 2027. gada 3. februārī.',
        ]);

        $this->assertSame('Tet', $r['name']);
        $this->assertSame(15.5, $r['amount']);
        $this->assertSame('2027-02-03', $r['next_payment']);
    }

    public function test_unknown_email_gives_name_only(): void
    {
        $r = $this->parse('Fwd: Sveiciens', 'me@gmail.com', [
            '---------- Forwarded message ---------',
            'From: Kaut kas <hello@kautkas.com>',
            'Subject: Sveiciens',
            '',
            'Sveiki, paldies par reģistrāciju.',
        ]);

        $this->assertSame('Kaut kas', $r['name']);
        $this->assertNull($r['amount']);
        $this->assertNull($r['next_payment']);
    }

    public function test_past_dates_are_ignored_and_thousands_handled(): void
    {
        $r = $this->parse('x', 'Foo <a@foo.lv>', [
            'Pasūtījuma datums: 10.12.2026',
            'Kopā: 1.299,00 €',
            'Termiņš: 01.03.2027',
        ]);

        $this->assertSame(1299.0, $r['amount']);
        $this->assertSame('2027-03-01', $r['next_payment']);
    }
}
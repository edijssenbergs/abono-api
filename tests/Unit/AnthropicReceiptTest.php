<?php

namespace Tests\Unit;

use App\Services\SubscriptionEmailParser;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class AnthropicReceiptTest extends TestCase
{
    private const FROM = '"Anthropic Ireland, Limited" <invoice+statements+acct_TEST@stripe.com>';

    private const PLAIN = 'Anthropic Ireland, Limited  (http://www.anthropic.com)

Receipt from Anthropic Ireland, Limited €21.78 Paid on December 7, 2026 with - 1234

Receipt #0000-0000-0000 Dec 7, 2026–Jan 7, 2027 Claude Pro Qty 1 €18.00 Subtotal €18.00 Total excluding tax €18.00 VAT - Latvia (21%) €3.78 Total €21.78 Amount paid €21.78 Download receipt';

    private function parse(string $from, string $body): array
    {
        return (new SubscriptionEmailParser())->parse(
            'Fwd: Your receipt from Anthropic Ireland, Limited #0000-0000-0000',
            $from,
            $body,
            new DateTimeImmutable('2026-12-14')
        );
    }

    public function test_stripe_receipt_uses_total_with_vat_and_product_name(): void
    {
        $r = $this->parse('me@gmail.com', "---------- Forwarded message ---------\nFrom: " . self::FROM
            . "\nSubject: Your receipt\n\n" . self::PLAIN);

        $this->assertSame('Claude Pro', $r['name']);
        $this->assertSame(21.78, $r['amount']);
        $this->assertSame('2027-01-07', $r['next_payment']);
    }

    public function test_broken_sender_line_does_not_leave_angle_bracket(): void
    {
        $body = "---------- Forwarded message ---------\nFrom: \"Anthropic Ireland, Limited\" <\n"
            . "Subject: Receipt\n\nTotal €9.99\nNext billing 20 January 2027";

        $r = $this->parse('me@gmail.com', $body);

        $this->assertSame('Anthropic', $r['name']);
        $this->assertSame(9.99, $r['amount']);
    }
}

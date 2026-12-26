<?php

namespace App\Services;

use App\Models\Faq;

/**
 * Replaces trade terms typed into FAQ answers with a link to the company and sample shop settings, so each term is kept in one place.
 *
 * @phpstan-import-type Correction from AuditTextCorrections
 */
class FaqTradeTerms extends AuditTextCorrections
{
    /**
     * Words that identify a question, with the phrases to replace in its answer.
     *
     * @var array<string, array<string, string>>
     */
    private const ANSWERS = [
        'Minimum Order Quantity' => [
            'Minimum order should be at least equivalent to one container 20 ft\.?,? 27 tons?\.' => 'Minimum order: {minimum_order}.',
        ],
        'quantity that can be shipped' => [
            'Generally \(with a variation of \+\/-\s*10%\) the quantity of material that can be shipped in a 20 ft container would be the following \(27 tons\)\.' => '{container_quantity}. The table shows more thicknesses.',
        ],
        'Delivery terms' => [
            'time required for processing and delivery to port is 3\s*-\s*4 weeks after receipt of a confirmed order or L\/C for standard sizes' => 'time to port is {time_to_port}',
            'shipping time is actual as per vessel planning\.(?! Port of shipment)' => 'shipping time is actual as per vessel planning. Port of shipment: {port}.',
        ],
        'Payment terms' => [
            'By Irrevocable L\/C at sight favouring first class bank\. The L\.C\. is to be drawn in the name of Royal Indian Exports\.' => 'Standard orders: {payment_standard}.',
            'In the case of custom\/user made products[^<>{}]*after shipment\.' => 'Custom orders: {payment_custom}.',
        ],
        'arrange for samples' => [
            'A standard sample is [^<>{}]*non-refundable\.' => '{samples}.',
        ],
        'quality assurance' => [
            'Our experienced staff inspects each shipment personally\. We adhere to all quality parameters\. Also we are open to independent third party inspections from any outside agencies\.' => 'We adhere to all quality parameters. {inspection}.',
        ],
    ];

    /**
     * @return list<Correction>
     */
    public function find(): array
    {
        $this->unresolved = [];
        $found = [];

        foreach (self::ANSWERS as $question => $phrases) {
            $faq = Faq::query()->where('question', 'like', '%'.$question.'%')->orderBy('position')->first();
            if (! $faq instanceof Faq) {
                $this->unresolved[] = 'No FAQ question contains "'.$question.'"';

                continue;
            }

            $rules = [];
            foreach ($phrases as $phrase => $replacement) {
                $rules[str_replace(' ', '\s+', $phrase)] = $replacement;
            }

            $correction = $this->correct($faq, 'answer', $rules);
            if ($correction !== null) {
                $found[] = $correction;
            }
            foreach ($phrases as $replacement) {
                preg_match('/\{\w+\}/', $replacement, $term);
                if (! str_contains($correction['new'] ?? $faq->answer, $term[0])) {
                    $this->unresolved[] = $this->label($faq, 'answer').': the text for '.$term[0].' was not found';
                }
            }
        }

        return $found;
    }
}

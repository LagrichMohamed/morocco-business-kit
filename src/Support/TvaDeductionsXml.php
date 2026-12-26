<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use LagrichMohamed\MoroccoBusinessKit\TvaDeduction;

/** @internal */
class TvaDeductionsXml
{
    protected const string ByteOrderMark = "\u{FEFF}";

    protected DOMDocument $document;

    /** @param array<int, TvaDeduction> $lines */
    public static function for(string $taxId, TvaRegime $regime, int $year, int $period, array $lines): string
    {
        return (new self)->build($taxId, $regime, $year, $period, $lines);
    }

    /** @param array<int, TvaDeduction> $lines */
    protected function build(string $taxId, TvaRegime $regime, int $year, int $period, array $lines): string
    {
        $this->document = new DOMDocument('1.0', 'UTF-8');
        $this->document->formatOutput = true;

        $root = $this->add($this->document, 'DeclarationReleveDeduction');
        $this->add($root, 'identifiantFiscal', $taxId);
        $this->add($root, 'annee', (string) $year);
        $this->add($root, 'periode', (string) $period);
        $this->add($root, 'regime', (string) $regime->value);

        $list = $this->add($root, 'releveDeductions');

        foreach ($lines as $index => $line) {
            $this->addLine($list, $index + 1, $line);
        }

        return self::ByteOrderMark.$this->document->saveXML($root, LIBXML_NOEMPTYTAG);
    }

    protected function addLine(DOMElement $list, int $number, TvaDeduction $line): void
    {
        $ht = Centimes::parse($line->ht);
        $tva = Centimes::parse($line->tva);

        $element = $this->add($list, 'rd');
        $this->add($element, 'ord', (string) $number);
        $this->add($element, 'num', $line->invoiceNumber);
        $this->add($element, 'des', $line->description);
        $this->add($element, 'mht', Centimes::format($ht));
        $this->add($element, 'tva', Centimes::format($tva));
        $this->add($element, 'ttc', Centimes::format($ht + $tva));

        $supplier = $this->add($element, 'refF');
        $this->add($supplier, 'if', $line->supplierTaxId);
        $this->add($supplier, 'nom', $line->supplierName);
        $this->add($supplier, 'ice', $line->supplierIce);

        $this->add($element, 'tx', sprintf('%d.00', Percent::from($line->rate)));

        if ($line->prorata !== null) {
            $this->add($element, 'prorata', (string) $line->prorata);
        }

        $payment = $this->add($element, 'mp');
        $this->add($payment, 'id', (string) $line->paymentMethod->value);

        $this->add($element, 'dpai', $line->paidOn->format('Y-m-d'));
        $this->add($element, 'dfac', $line->invoicedOn->format('Y-m-d'));
    }

    protected function add(DOMNode $parent, string $name, ?string $text = null): DOMElement
    {
        $element = new DOMElement($name);
        $parent->appendChild($element);

        if ($text !== null) {
            $element->appendChild($this->document->createTextNode($text));
        }

        return $element;
    }
}

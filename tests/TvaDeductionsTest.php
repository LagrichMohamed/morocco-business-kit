<?php

use LagrichMohamed\MoroccoBusinessKit\Exceptions\CannotSaveZip;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaDeductions;
use LagrichMohamed\MoroccoBusinessKit\PaymentMethod;
use LagrichMohamed\MoroccoBusinessKit\TvaDeduction;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductionIssue;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductionIssueCode;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductions;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

function deduction(mixed ...$changes): TvaDeduction
{
    return new TvaDeduction(...[
        'invoiceNumber' => 'F-2027-014',
        'description' => 'Fournitures de bureau',
        'ht' => '1000.00',
        'tva' => '200.00',
        'rate' => TvaRate::Standard,
        'supplierName' => 'Exemple SARL',
        'supplierTaxId' => '99900002',
        'supplierIce' => '999000001000075',
        'paymentMethod' => PaymentMethod::Transfer,
        'paidOn' => new DateTimeImmutable('2027-01-20'),
        'invoicedOn' => new DateTimeImmutable('2027-01-05'),
        ...$changes,
    ]);
}

function january(TvaDeduction ...$lines): TvaDeductions
{
    $deductions = TvaDeductions::monthly(taxId: '99900001', year: 2027, month: 1);

    array_map($deductions->add(...), $lines);

    return $deductions;
}

function issues(array $issues): array
{
    return array_map(fn (TvaDeductionIssue $issue) => [$issue->line, $issue->field, $issue->code], $issues);
}

it('makes the file described in the tax office’s annex', function () {
    $deductions = january(
        deduction(),
        deduction(
            invoiceNumber: 'A/77',
            description: 'Transport & livraison <express>',
            ht: '99.9',
            tva: '10',
            rate: TvaRate::Reduced,
            supplierName: 'Société Démo',
            supplierTaxId: '99900003',
            supplierIce: '999 000 002 0000 48',
            paymentMethod: PaymentMethod::Cash,
            prorata: 70,
        ),
    );

    $expected = <<<'XML'
    <DeclarationReleveDeduction>
      <identifiantFiscal>99900001</identifiantFiscal>
      <annee>2027</annee>
      <periode>1</periode>
      <regime>1</regime>
      <releveDeductions>
        <rd>
          <ord>1</ord>
          <num>F-2027-014</num>
          <des>Fournitures de bureau</des>
          <mht>1000.00</mht>
          <tva>200.00</tva>
          <ttc>1200.00</ttc>
          <refF>
            <if>99900002</if>
            <nom>Exemple SARL</nom>
            <ice>999000001000075</ice>
          </refF>
          <tx>20.00</tx>
          <mp>
            <id>4</id>
          </mp>
          <dpai>2027-01-20</dpai>
          <dfac>2027-01-05</dfac>
        </rd>
        <rd>
          <ord>2</ord>
          <num>A/77</num>
          <des>Transport &amp; livraison &lt;express&gt;</des>
          <mht>99.90</mht>
          <tva>10.00</tva>
          <ttc>109.90</ttc>
          <refF>
            <if>99900003</if>
            <nom>Société Démo</nom>
            <ice>999000002000048</ice>
          </refF>
          <tx>10.00</tx>
          <prorata>70</prorata>
          <mp>
            <id>1</id>
          </mp>
          <dpai>2027-01-20</dpai>
          <dfac>2027-01-05</dfac>
        </rd>
      </releveDeductions>
    </DeclarationReleveDeduction>
    XML;

    expect($deductions->errors())->toBe([])
        ->and($deductions->warnings())->toBe([])
        ->and($deductions->toXml())->toBe("\xEF\xBB\xBF{$expected}");
});

it('writes the quarter and the quarterly regime', function () {
    $xml = TvaDeductions::quarterly(taxId: '99900001', year: 2027, quarter: 4)->add(deduction())->toXml();

    expect($xml)->toContain("<periode>4</periode>\n  <regime>2</regime>");
});

it('keeps an empty element for the supplier ID that is missing', function () {
    expect(january(deduction(supplierTaxId: null))->toXml())->toContain('<if></if>')
        ->and(january(deduction(supplierIce: null))->toXml())->toContain('<ice></ice>');
});

it('writes back every special character', function () {
    $text = "L’« été » & <b> \"x\" 'y' ]]> فاتورة 🧾";
    $document = new DOMDocument;
    $document->loadXML(january(deduction(description: $text))->toXml());

    expect($document->getElementsByTagName('des')->item(0)->textContent)->toBe($text);
});

it('uses the payment codes of the annex', function () {
    expect(array_column(PaymentMethod::cases(), 'value', 'name'))->toBe([
        'Cash' => 1, 'Cheque' => 2, 'DirectDebit' => 3, 'Transfer' => 4, 'Bill' => 5, 'Offset' => 6, 'Other' => 7,
    ]);
});

it('totals the amounts printed on the invoices', function () {
    $deductions = january(deduction(ht: '0.10', tva: '0.20'), deduction(ht: '999.99', tva: '200.01'));

    expect($deductions->totals())->toBe(['ht' => '1000.09', 'tva' => '200.21', 'ttc' => '1200.30'])
        ->and(january()->totals())->toBe(['ht' => '0.00', 'tva' => '0.00', 'ttc' => '0.00'])
        ->and(fn () => january(deduction(ht: 'abc'))->totals())->toThrow(InvalidAmount::class);
});

it('reports what stops the file', function (array $changes, string $field, TvaDeductionIssueCode $code) {
    $deductions = january(deduction(), deduction(...$changes));

    expect(issues($deductions->errors()))->toBe([[2, $field, $code]])
        ->and(fn () => $deductions->toXml())->toThrow(InvalidTvaDeductions::class, "line 2, {$field}");
})->with([
    'no invoice number' => [['invoiceNumber' => ''], 'invoiceNumber', TvaDeductionIssueCode::MissingInvoiceNumber],
    'blank description' => [['description' => "\u{A0} "], 'description', TvaDeductionIssueCode::MissingDescription],
    'no supplier name' => [['supplierName' => ''], 'supplierName', TvaDeductionIssueCode::MissingSupplierName],
    'neither an IF nor an ICE' => [['supplierTaxId' => null, 'supplierIce' => ' '], 'supplierTaxId', TvaDeductionIssueCode::MissingSupplierId],
    'control character' => [['description' => "Fourni\x01tures"], 'description', TvaDeductionIssueCode::ForbiddenCharacter],
    'text that is not UTF-8' => [['supplierName' => "Soci\xE9t\xE9"], 'supplierName', TvaDeductionIssueCode::ForbiddenCharacter],
    'control character in an ID' => [['supplierIce' => "99\x02"], 'supplierIce', TvaDeductionIssueCode::ForbiddenCharacter],
    'negative HT' => [['ht' => '-1000.00'], 'ht', TvaDeductionIssueCode::InvalidAmount],
    'TVA with a comma' => [['tva' => '200,00'], 'tva', TvaDeductionIssueCode::InvalidAmount],
    'rate above 100' => [['rate' => 101], 'rate', TvaDeductionIssueCode::InvalidRate],
    'prorata above 100' => [['prorata' => '100.01'], 'prorata', TvaDeductionIssueCode::InvalidProrata],
    'negative prorata' => [['prorata' => -1], 'prorata', TvaDeductionIssueCode::InvalidProrata],
    'prorata as text' => [['prorata' => '70%'], 'prorata', TvaDeductionIssueCode::InvalidProrata],
]);

it('reports a wrong declaration', function (TvaDeductions $deductions, string $field, TvaDeductionIssueCode $code) {
    expect(issues($deductions->errors()))->toBe([[null, $field, $code]])
        ->and(fn () => $deductions->toXml())->toThrow(InvalidTvaDeductions::class, $field);
})->with([
    'IF with a letter' => [fn () => TvaDeductions::monthly('9990000A', 2027, 1), 'taxId', TvaDeductionIssueCode::InvalidTaxId],
    'no IF' => [fn () => TvaDeductions::monthly('', 2027, 1), 'taxId', TvaDeductionIssueCode::InvalidTaxId],
    'two-digit year' => [fn () => TvaDeductions::monthly('99900001', 27, 1), 'year', TvaDeductionIssueCode::InvalidYear],
    'month 0' => [fn () => TvaDeductions::monthly('99900001', 2027, 0), 'month', TvaDeductionIssueCode::InvalidMonth],
    'month 13' => [fn () => TvaDeductions::monthly('99900001', 2027, 13), 'month', TvaDeductionIssueCode::InvalidMonth],
    'quarter 5' => [fn () => TvaDeductions::quarterly('99900001', 2027, 5), 'quarter', TvaDeductionIssueCode::InvalidQuarter],
]);

it('gives every error with the exception', function () {
    $deductions = january(deduction(ht: '', tva: ''));

    try {
        $deductions->toXml();
    } catch (InvalidTvaDeductions $exception) {
        expect(issues($exception->errors))->toBe(issues($deductions->errors()))
            ->and($exception->errors)->toHaveCount(2);

        return;
    }

    $this->fail('No exception was thrown.');
});

it('accepts a prorata from 0 to 100', function (int|string $prorata) {
    expect(january(deduction(prorata: $prorata))->toXml())->toContain("<prorata>{$prorata}</prorata>");
})->with([0, 100, '66.67']);

it('warns about a probable mistake but still makes the file', function (array $changes, string $field, TvaDeductionIssueCode $code) {
    $deductions = january(deduction(...$changes));

    expect(issues($deductions->warnings()))->toBe([[1, $field, $code]])
        ->and($deductions->errors())->toBe([])
        ->and($deductions->toXml())->toContain('<rd>');
})->with([
    'ICE with a wrong key' => [['supplierIce' => '999000001000076'], 'supplierIce', TvaDeductionIssueCode::MalformedIce],
    'no IF' => [['supplierTaxId' => ''], 'supplierTaxId', TvaDeductionIssueCode::MissingSupplierTaxId],
    'no ICE' => [['supplierIce' => null], 'supplierIce', TvaDeductionIssueCode::MissingSupplierIce],
    'TVA too high' => [['tva' => '201.01'], 'tva', TvaDeductionIssueCode::UnexpectedTva],
    'TVA too low' => [['tva' => '198.99'], 'tva', TvaDeductionIssueCode::UnexpectedTva],
    'paid before the invoice' => [['paidOn' => new DateTime('2027-01-04')], 'paidOn', TvaDeductionIssueCode::PaidBeforeInvoice],
    'paid after the month' => [['paidOn' => new DateTime('2027-02-01')], 'paidOn', TvaDeductionIssueCode::PaidAfterPeriod],
]);

it('does not warn at the limits', function (array $changes) {
    expect(january(deduction(...$changes))->warnings())->toBe([]);
})->with([
    'TVA 1 dirham higher' => [['tva' => '201.00']],
    'TVA 1 dirham lower' => [['tva' => '199.00']],
    'paid on the day of the invoice' => [['paidOn' => new DateTime('2027-01-05')]],
    'paid on the last day of the month' => [['paidOn' => new DateTime('2027-01-31 23:59')]],
    'paid in an earlier year' => [['paidOn' => new DateTime('2026-12-31'), 'invoicedOn' => new DateTime('2026-12-01')]],
]);

it('knows when a quarter ends', function (string $paidOn, array $warnings) {
    $deductions = TvaDeductions::quarterly('99900001', 2027, 2)->add(deduction(paidOn: new DateTime($paidOn)));

    expect(issues($deductions->warnings()))->toBe($warnings);
})->with([
    ['2027-06-30', []],
    ['2027-07-01', [[1, 'paidOn', TvaDeductionIssueCode::PaidAfterPeriod]]],
]);

it('warns when the same payment of an invoice comes twice', function (array $changes) {
    $deductions = january(deduction(), deduction(invoiceNumber: 'F-2'), deduction(...$changes));

    expect(issues($deductions->warnings()))->toContain([3, 'invoiceNumber', TvaDeductionIssueCode::DuplicateInvoice]);
})->with([
    'same line' => [[]],
    'same rate as a number' => [['rate' => 20]],
    'same day at another time' => [['paidOn' => new DateTime('2027-01-20 15:30')]],
    'same IF, no ICE' => [['supplierIce' => null]],
    'same ICE with spaces, no IF' => [['supplierIce' => '999 000 001 0000 75', 'supplierTaxId' => null]],
]);

it('accepts one line per rate and per payment of an invoice', function (array $changes) {
    $deductions = january(deduction(), deduction(...$changes));

    expect($deductions->warnings())->toBe([]);
})->with([
    'two rates' => [['rate' => TvaRate::Reduced, 'tva' => '100.00']],
    'two payment dates' => [['paidOn' => new DateTime('2027-01-25')]],
]);

it('does not confuse two suppliers with the same invoice number', function () {
    $deductions = january(deduction(), deduction(supplierTaxId: '99900003', supplierIce: '999000002000048'));

    expect($deductions->warnings())->toBe([]);
});

it('has a message for every code in every language', function (TvaDeductionIssueCode $code) {
    $messages = array_map($code->message(...), ['fr', 'en', 'ar']);

    expect(array_unique($messages))->toHaveCount(3)
        ->and(implode($messages))->not->toContain('morocco-business-kit::')
        ->and((new TvaDeductionIssue(1, 'ht', $code))->message('fr'))->toBe($messages[0]);
})->with(TvaDeductionIssueCode::cases());

it('saves a ZIP that holds one XML file', function () {
    $path = tempnam(sys_get_temp_dir(), 'mbk');
    $deductions = january(deduction());

    $deductions->saveZip($path);

    $zip = new ZipArchive;
    $zip->open($path);

    expect($zip->numFiles)->toBe(1)
        ->and($zip->getNameIndex(0))->toEndWith('.xml')
        ->and($zip->getFromIndex(0))->toBe($deductions->toXml());

    $zip->close();
    unlink($path);
})->skip(! class_exists(ZipArchive::class), 'Needs ext-zip.');

it('names the XML after the company, the year and the period', function (TvaDeductions $deductions, string $name) {
    $path = tempnam(sys_get_temp_dir(), 'mbk');
    $deductions->add(deduction())->saveZip($path);

    $zip = new ZipArchive;
    $zip->open($path);

    expect($zip->getNameIndex(0))->toBe($name);

    $zip->close();
    unlink($path);
})->with([
    [fn () => TvaDeductions::monthly('99900001', 2027, 1), 'releve-deductions-99900001-2027-01.xml'],
    [fn () => TvaDeductions::monthly('99900001', 2027, 12), 'releve-deductions-99900001-2027-12.xml'],
    [fn () => TvaDeductions::quarterly('99900001', 2027, 1), 'releve-deductions-99900001-2027-T1.xml'],
])->skip(! class_exists(ZipArchive::class), 'Needs ext-zip.');

it('says that ext-zip is missing', function () {
    january(deduction())->saveZip('releve.zip');
})->throws(CannotSaveZip::class, '"zip"')->skip(class_exists(ZipArchive::class), 'Only without ext-zip.');

it('says that the ZIP cannot be written', function () {
    january(deduction())->saveZip(sys_get_temp_dir().'/mbk-no-such-folder/releve.zip');
})->throws(CannotSaveZip::class, 'mbk-no-such-folder')->skip(! class_exists(ZipArchive::class), 'Needs ext-zip.');

it('does not write a file when there are errors', function () {
    $path = sys_get_temp_dir().'/mbk-'.uniqid().'.zip';

    expect(fn () => january(deduction(ht: ''))->saveZip($path))->toThrow(InvalidTvaDeductions::class)
        ->and(file_exists($path))->toBeFalse();
});

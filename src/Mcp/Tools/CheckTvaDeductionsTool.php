<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use DateTimeImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\PaymentMethod;
use LagrichMohamed\MoroccoBusinessKit\TvaDeduction;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductionIssue;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductions;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('check-tva-deductions')]
#[Description('Checks a list of supplier invoices before it goes into the Moroccan TVA deductions file (relevé de déductions). Returns the errors that stop the file, the warnings to check on the invoices, and the totals. Leave out what you cannot read on an invoice: never guess an amount or a number. It does not write or send a file.')]
#[IsReadOnly]
class CheckTvaDeductionsTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $text = ['nullable', 'string'];

        $request->validate([
            'tax_id' => $text,
            'year' => ['required', 'integer'],
            'month' => ['required_without:quarter', 'nullable', 'integer'],
            'quarter' => ['prohibits:month', 'nullable', 'integer'],
            'lines' => ['required', 'array'],
            'lines.*' => ['array'],
            'lines.*.invoice_number' => $text,
            'lines.*.description' => $text,
            'lines.*.ht' => $text,
            'lines.*.tva' => $text,
            'lines.*.rate' => ['required', 'integer'],
            'lines.*.supplier_name' => $text,
            'lines.*.supplier_tax_id' => $text,
            'lines.*.supplier_ice' => $text,
            'lines.*.payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'lines.*.paid_on' => ['required', 'date_format:Y-m-d'],
            'lines.*.invoiced_on' => ['required', 'date_format:Y-m-d'],
            'lines.*.prorata' => $text,
        ]);

        $deductions = $this->deductions($request);

        return Response::structured([
            'errors' => array_map($this->describe(...), $deductions->errors()),
            'warnings' => array_map($this->describe(...), $deductions->warnings()),
            'totals' => $this->totals($deductions),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'tax_id' => $schema->string()
                ->description('The tax ID (identifiant fiscal, IF) of the company that declares, as text.'),
            'year' => $schema->integer()->description('The year of the declaration.')->required(),
            'month' => $schema->integer()->description('1 to 12, for a monthly declaration.'),
            'quarter' => $schema->integer()->description('1 to 4, for a quarterly declaration. Give the month or the quarter, not both.'),
            'lines' => $schema->array()
                ->items($schema->object([
                    'invoice_number' => $schema->string(),
                    'description' => $schema->string()->description('What was bought.'),
                    'ht' => $schema->string()->description("The HT amount printed on the invoice, as text such as '1250.50'."),
                    'tva' => $schema->string()->description('The TVA amount printed on the invoice, as text. Do not calculate it.'),
                    'rate' => $schema->integer()->description('The TVA rate as a whole percentage.')->required(),
                    'supplier_name' => $schema->string(),
                    'supplier_tax_id' => $schema->string()->description('The IF of the supplier, as text.'),
                    'supplier_ice' => $schema->string()->description('The ICE of the supplier, as text.'),
                    'payment_method' => $schema->integer()
                        ->enum(array_column(PaymentMethod::cases(), 'value'))
                        ->description('1 cash, 2 cheque, 3 direct debit, 4 transfer, 5 bill (effet), 6 offset (compensation), 7 other.')
                        ->required(),
                    'paid_on' => $schema->string()->description('The payment date, as YYYY-MM-DD.')->required(),
                    'invoiced_on' => $schema->string()->description('The invoice date, as YYYY-MM-DD.')->required(),
                    'prorata' => $schema->string()->description("The deduction prorata as a percentage, such as '70'. Leave it out when there is none."),
                ]))
                ->description('One line per supplier invoice. An invoice with several TVA rates or several payments needs one line for each.')
                ->required(),
        ];
    }

    protected function deductions(Request $request): TvaDeductions
    {
        $taxId = $request->string('tax_id')->value();
        $year = $request->integer('year');

        $deductions = $request->filled('quarter')
            ? TvaDeductions::quarterly($taxId, $year, $request->integer('quarter'))
            : TvaDeductions::monthly($taxId, $year, $request->integer('month'));

        foreach ($request->array('lines') as $line) {
            $deductions->add($this->deduction(new Fluent((array) $line)));
        }

        return $deductions;
    }

    /** @param Fluent<array-key, mixed> $line */
    protected function deduction(Fluent $line): TvaDeduction
    {
        return new TvaDeduction(
            invoiceNumber: $line->string('invoice_number')->value(),
            description: $line->string('description')->value(),
            ht: $line->string('ht')->value(),
            tva: $line->string('tva')->value(),
            rate: $line->integer('rate'),
            supplierName: $line->string('supplier_name')->value(),
            supplierTaxId: $line->string('supplier_tax_id')->value(),
            supplierIce: $line->string('supplier_ice')->value(),
            paymentMethod: PaymentMethod::from($line->integer('payment_method')),
            paidOn: new DateTimeImmutable($line->string('paid_on')->value()),
            invoicedOn: new DateTimeImmutable($line->string('invoiced_on')->value()),
            prorata: $line->filled('prorata') ? $line->string('prorata')->value() : null,
        );
    }

    /** @return array{line: int|null, field: string, code: string, message: string} */
    protected function describe(TvaDeductionIssue $issue): array
    {
        return [
            'line' => $issue->line,
            'field' => Str::snake($issue->field),
            'code' => $issue->code->value,
            'message' => $issue->message(),
        ];
    }

    /** @return array{ht: string, tva: string, ttc: string}|null */
    protected function totals(TvaDeductions $deductions): ?array
    {
        try {
            return $deductions->totals();
        } catch (InvalidAmount) {
            return null;
        }
    }
}

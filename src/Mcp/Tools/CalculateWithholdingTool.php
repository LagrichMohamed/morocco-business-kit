<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use LagrichMohamed\MoroccoBusinessKit\IncomeTaxWithholding;
use LagrichMohamed\MoroccoBusinessKit\InvoiceTotals;
use LagrichMohamed\MoroccoBusinessKit\TvaWithholding;
use LagrichMohamed\MoroccoBusinessKit\Withholding;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('calculate-withholding')]
#[Description('Calculates Moroccan withholding tax (retenue à la source) on an invoice: income tax on fees, TVA, and the net to pay. Ask the user which cases apply. Never decide yourself who must withhold: it depends on the payer, the service and the date.')]
#[IsReadOnly]
class CalculateWithholdingTool extends Tool
{
    protected const string None = 'none';

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate([
            'lines' => ['required', 'array'],
            'income_tax' => ['required', Rule::in($this->choices(IncomeTaxWithholding::cases()))],
            'tva' => ['required', Rule::in($this->choices(TvaWithholding::cases()))],
        ]);

        $incomeTax = $request->enum('income_tax', IncomeTaxWithholding::class);
        $tva = $request->enum('tva', TvaWithholding::class);

        try {
            $totals = InvoiceTotals::for($request->array('lines'));
            $payment = Withholding::for($totals, incomeTax: $incomeTax, tva: $tva);
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'ht' => $totals->ht,
            'tva' => $totals->tva,
            'ttc' => $totals->ttc,
            'income_tax_withheld' => $payment->incomeTax,
            'income_tax_article' => $incomeTax?->article(),
            'tva_withheld' => $payment->tva,
            'tva_article' => $tva?->article(),
            'net_to_pay' => $payment->netToPay,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'lines' => InvoiceLinesSchema::for($schema),
            'income_tax' => $schema->string()
                ->enum($this->choices(IncomeTaxWithholding::cases()))
                ->description('Who receives the fees: a company (5% of HT), or a person under the RNR or RNS regime (10% of HT). "none" when no income tax is withheld. Ask the user.')
                ->required(),
            'tva' => $schema->string()
                ->enum($this->choices(TvaWithholding::cases()))
                ->description('Whether the supplier gave a tax certificate, called attestation de régularité fiscale: with it 75% of the TVA is withheld, without it 100%. "none" when no TVA is withheld. Ask the user.')
                ->required(),
        ];
    }

    /**
     * @param  array<int, IncomeTaxWithholding|TvaWithholding>  $cases
     * @return array<int, string>
     */
    protected function choices(array $cases): array
    {
        return [...array_column($cases, 'value'), self::None];
    }
}

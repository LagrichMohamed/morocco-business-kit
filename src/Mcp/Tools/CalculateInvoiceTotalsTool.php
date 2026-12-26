<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use InvalidArgumentException;
use LagrichMohamed\MoroccoBusinessKit\InvoiceTotals;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('calculate-invoice-totals')]
#[Description('Calculates the total of each line, the HT and TVA per rate, and the HT, TVA and TTC totals of a Moroccan invoice. Each line is rounded half up to the centime, and TVA is calculated once per rate. It does not decide which rate applies: ask the user when a rate is not known.')]
#[IsReadOnly]
class CalculateInvoiceTotalsTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['lines' => ['required', 'array']]);

        try {
            $totals = InvoiceTotals::for($request->array('lines'));
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'ht' => $totals->ht,
            'tva' => $totals->tva,
            'ttc' => $totals->ttc,
            'lines' => $totals->lines,
            'rates' => $totals->rates,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['lines' => InvoiceLinesSchema::for($schema)];
    }
}

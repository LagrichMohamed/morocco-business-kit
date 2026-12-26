<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\Tva;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('calculate-tva')]
#[Description('Calculates Moroccan TVA (VAT) from an amount before tax (HT) or including tax (TTC), rounded half up to the centime. Returns HT, TVA and TTC. It does not decide which rate applies: ask the user when the rate is not known.')]
#[IsReadOnly]
class CalculateTvaTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate([
            'amount' => ['required', 'string'],
            'from' => ['required', Rule::in(['ht', 'ttc'])],
            'rate' => ['required', 'integer', 'between:0,100'],
        ]);

        $amount = $request->string('amount')->value();
        $rate = $request->integer('rate');

        try {
            $tva = $request->get('from') === 'ht'
                ? Tva::fromHt($amount, $rate)
                : Tva::fromTtc($amount, $rate);
        } catch (InvalidAmount $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'ht' => $tva->ht,
            'tva' => $tva->tva,
            'ttc' => $tva->ttc,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'amount' => $schema->string()
                ->description("The amount in dirhams as text, such as '1250.50'. No thousands separator, and at most two decimals.")
                ->required(),
            'from' => $schema->string()
                ->enum(['ht', 'ttc'])
                ->description('Whether the amount is before tax (ht) or including tax (ttc).')
                ->required(),
            'rate' => $schema->integer()
                ->min(0)
                ->max(100)
                ->description('The TVA rate as a whole percentage: 20 (standard) or 10 (reduced) since 1 January 2026, 0 for an exempt sale, or the original rate of an older invoice.')
                ->required(),
        ];
    }
}

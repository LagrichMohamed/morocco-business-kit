<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/** @internal */
class InvoiceLinesSchema
{
    public static function for(JsonSchema $schema): Type
    {
        return $schema->array()
            ->items($schema->object([
                'quantity' => $schema->string()
                    ->description("The quantity as text, such as '1.5', with at most three decimals.")
                    ->required(),
                'price' => $schema->string()
                    ->description("The unit price before tax (HT), after any discount, as text such as '1250.50'.")
                    ->required(),
                'rate' => $schema->integer()
                    ->min(0)
                    ->max(100)
                    ->description('The TVA rate of the line as a whole percentage. 0 for an exempt line.')
                    ->required(),
            ]))
            ->description('The lines of the invoice.')
            ->required();
    }
}

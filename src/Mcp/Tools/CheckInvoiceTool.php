<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\UnknownInvoiceItem;
use LagrichMohamed\MoroccoBusinessKit\InvoiceCheck;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('check-invoice')]
#[Description('Lists the items that Moroccan law requires and that are missing from an invoice, with the article that asks for each one, and any ICE that is not well formed. "complete" is true when both lists are empty. Leave out what you cannot read on the invoice: never guess a value. An empty result does not prove that the invoice is compliant. Not for sellers who are auto-entrepreneurs or under the contribution professionnelle unique, because article 145 of the tax code does not apply to them.')]
#[IsReadOnly]
class CheckInvoiceTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $conditions = ['client_is_business', 'tva_exempt', 'seller_in_trade_register'];

        $request->validate(array_fill_keys($conditions, ['boolean']));

        try {
            $check = InvoiceCheck::for(
                array_diff_key($request->all(), array_flip($conditions)),
                clientIsBusiness: $request->boolean('client_is_business', true),
                tvaExempt: $request->boolean('tva_exempt'),
                sellerInTradeRegister: $request->boolean('seller_in_trade_register', true),
            );
        } catch (UnknownInvoiceItem $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'complete' => $check->isComplete(),
            'missing' => array_map($this->describe(...), $check->missing()),
            'malformed' => array_map($this->describe(...), $check->malformed()),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        $items = Arr::mapWithKeys(InvoiceItem::cases(), fn (InvoiceItem $item) => [
            $item->value => $this->itemSchema($schema, $item)->description($item->label('en')),
        ]);

        return [
            ...$items,
            'client_is_business' => $schema->boolean()
                ->description('Whether the client is a business. Ask the user when it is not clear.')
                ->default(true),
            'tva_exempt' => $schema->boolean()
                ->description('Whether the sale is exempt from TVA or under a suspension. Ask the user when it is not clear.')
                ->default(false),
            'seller_in_trade_register' => $schema->boolean()
                ->description('Whether the seller is in the trade register. Ask the user when it is not clear.')
                ->default(true),
        ];
    }

    protected function itemSchema(JsonSchema $schema, InvoiceItem $item): Type
    {
        if ($item !== InvoiceItem::Lines) {
            return $schema->string();
        }

        return $schema->array()->items($schema->object([
            'description' => $schema->string(),
            'quantity' => $schema->string(),
            'price' => $schema->string(),
        ]));
    }

    /** @return array{item: string, label: string, article: string} */
    protected function describe(InvoiceItem $item): array
    {
        return [
            'item' => $item->value,
            'label' => $item->label(),
            'article' => $item->article(),
        ];
    }
}

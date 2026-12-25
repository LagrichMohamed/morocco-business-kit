<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use LagrichMohamed\MoroccoBusinessKit\Rib;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('check-rib')]
#[Description('Checks whether a Moroccan RIB (bank account number) is well formed: 24 digits with a correct check key. Returns the bank name when the bank code is known, and the IBAN. Well formed does not mean that the account exists.')]
#[IsReadOnly]
class CheckRibTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $request->validate(['rib' => ['required']]);

        $rib = Rib::tryFrom($request->get('rib'));

        return Response::structured([
            'well_formed' => $rib !== null,
            'bank' => $rib?->bank()?->label(),
            'iban' => $rib?->iban(),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'rib' => $schema->string()
                ->description('The RIB to check, as text so that leading zeros are kept. Spaces, dots and hyphens are allowed.')
                ->required(),
        ];
    }
}

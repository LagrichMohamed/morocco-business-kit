<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use LagrichMohamed\MoroccoBusinessKit\Ice;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('check-ice')]
#[Description('Checks whether a Moroccan ICE (company identifier) is well formed: 15 digits with a correct check key. Returns the cleaned ICE. Well formed does not mean that the company exists.')]
#[IsReadOnly]
class CheckIceTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $request->validate(['ice' => ['required']]);

        $ice = Ice::tryFrom($request->get('ice'));

        return Response::structured([
            'well_formed' => $ice !== null,
            'ice' => $ice?->__toString(),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'ice' => $schema->string()
                ->description('The ICE to check, as text so that leading zeros are kept. Spaces, dots and hyphens are allowed.')
                ->required(),
        ];
    }
}

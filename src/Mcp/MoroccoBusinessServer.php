<?php

namespace LagrichMohamed\MoroccoBusinessKit\Mcp;

use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateInvoiceTotalsTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateTvaTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateWithholdingTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckIceTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckInvoiceTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckRibTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckTvaDeductionsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Morocco Business Kit')]
#[Version('0.3.2')]
#[Instructions('Checks Moroccan ICE and RIB numbers, calculates TVA, invoice totals and withholding tax, lists the items missing from an invoice, and checks a list of TVA deductions. Use these tools instead of working out check keys or amounts yourself. Ask the user for a rate or a case you do not know: never decide which tax rule applies. "Well formed" only means that the format and check key are correct. It does not mean that the company or account exists, so never call a number "verified". An invoice with nothing missing is not proven compliant, so never call it "compliant" or "valid".')]
class MoroccoBusinessServer extends Server
{
    protected array $tools = [
        CheckIceTool::class,
        CheckRibTool::class,
        CalculateTvaTool::class,
        CheckInvoiceTool::class,
        CalculateInvoiceTotalsTool::class,
        CalculateWithholdingTool::class,
        CheckTvaDeductionsTool::class,
    ];
}

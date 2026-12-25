<?php

use LagrichMohamed\MoroccoBusinessKit\Tests\TestCase;

pest()->extend(TestCase::class)->in(__DIR__);
pest()->group('mcp')->in('Mcp');

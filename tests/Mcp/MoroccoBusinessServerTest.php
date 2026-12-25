<?php

use Laravel\Mcp\Facades\Mcp;

it('is registered as a local server', function () {
    expect(Mcp::getLocalServer('morocco-business-kit'))->not->toBeNull();
});

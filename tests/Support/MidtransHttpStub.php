<?php

namespace Tests\Support;

// The SDK exposes this HTTP stub hook in ApiRequestor::remoteCall().
class MidtransHttpStub
{
    public static bool $stubHttp = true;

    public static string $stubHttpResponse = '{}';

    public static array $lastHttpRequest = [];
}

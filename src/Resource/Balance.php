<?php

declare(strict_types=1);

namespace Agilis\Ads\Resource;

use Agilis\Ads\ApiResponse;

/**
 * Your balance: free test funds for Test mode.
 *
 * @phpstan-type TestFundsResult array{
 *     return_code: string,
 *     amount_added: float|int,
 *     currency: string,
 *     balance: float|int,
 *     organisation_balance: float|int,
 *     message: string,
 * }
 */
final class Balance extends AbstractResource
{
    /**
     * POST /balance/test-funds: adds free test funds to your Test balance.
     *
     * Test keys only: nothing is charged and a Live balance is never changed. A Live key gets a
     * `PermissionException` (HTTP 403, `E1`). The response has the `TestFundsResult` shape.
     */
    public function addTestFunds(): ApiResponse
    {
        return $this->sendJson('POST', '/balance/test-funds', null);
    }
}

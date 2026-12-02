<?php

namespace App\Exceptions;

use RuntimeException;

/** Business-rule failure (not enough stock, wrong status...). Rolls back the transaction and returns 422. */
class StockException extends RuntimeException
{
    public function render($request)
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}

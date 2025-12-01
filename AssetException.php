<?php
/**
 * FrontAccounting Asset Management Exceptions
 *
 * Custom exceptions for asset management functionality.
 *
 * @package FA\Modules\AssetManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\AssetManagement;

/**
 * Asset Exception
 *
 * Base exception for asset management operations
 */
class AssetException extends \Exception
{
    public function __construct(string $message, int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
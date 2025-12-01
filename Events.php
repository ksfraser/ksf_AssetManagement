<?php
/**
 * FrontAccounting Asset Management Events
 *
 * Event classes for asset management functionality.
 *
 * @package FA\Modules\AssetManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\AssetManagement;

/**
 * Base Asset Event
 */
abstract class AssetEvent
{
    protected FixedAsset $asset;

    public function __construct(FixedAsset $asset)
    {
        $this->asset = $asset;
    }

    public function getAsset(): FixedAsset
    {
        return $this->asset;
    }
}

/**
 * Asset Created Event
 */
class AssetCreatedEvent extends AssetEvent
{
    // Event data available through parent
}

/**
 * Asset Updated Event
 */
class AssetUpdatedEvent extends AssetEvent
{
    // Event data available through parent
}

/**
 * Asset Maintenance Recorded Event
 */
class AssetMaintenanceRecordedEvent
{
    private AssetMaintenance $maintenance;

    public function __construct(AssetMaintenance $maintenance)
    {
        $this->maintenance = $maintenance;
    }

    public function getMaintenance(): AssetMaintenance
    {
        return $this->maintenance;
    }

    public function getAssetId(): string
    {
        return $this->maintenance->getAssetId();
    }

    public function getMaintenanceType(): string
    {
        return $this->maintenance->getMaintenanceType();
    }
}

/**
 * Asset Disposed Event
 */
class AssetDisposedEvent
{
    private FixedAsset $asset;
    private AssetDisposal $disposal;

    public function __construct(FixedAsset $asset, AssetDisposal $disposal)
    {
        $this->asset = $asset;
        $this->disposal = $disposal;
    }

    public function getAsset(): FixedAsset
    {
        return $this->asset;
    }

    public function getDisposal(): AssetDisposal
    {
        return $this->disposal;
    }

    public function getAssetId(): string
    {
        return $this->asset->getAssetId();
    }

    public function getDisposalType(): string
    {
        return $this->disposal->getDisposalType();
    }
}

/**
 * Depreciation Calculated Event
 */
class DepreciationCalculatedEvent
{
    private string $assetId;
    private array $depreciationData;

    public function __construct(string $assetId, array $depreciationData)
    {
        $this->assetId = $assetId;
        $this->depreciationData = $depreciationData;
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getDepreciationData(): array
    {
        return $this->depreciationData;
    }

    public function getAccumulatedDepreciation(): float
    {
        return $this->depreciationData['accumulatedDepreciation'] ?? 0.0;
    }

    public function getCurrentBookValue(): float
    {
        return $this->depreciationData['currentBookValue'] ?? 0.0;
    }
}
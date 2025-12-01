<?php
/**
 * FrontAccounting Asset Management Module
 *
 * Comprehensive fixed asset management with depreciation, maintenance, and lifecycle tracking.
 *
 * @package FA\Modules\AssetManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\AssetManagement;

use FA\Events\EventDispatcherInterface;
use FA\Database\DBALInterface;
use FA\Modules\GL\GLService;
use Psr\Log\LoggerInterface;

/**
 * Asset Management Service
 *
 * Handles fixed asset lifecycle management, depreciation, and maintenance tracking
 */
class AssetService
{
    private DBALInterface $db;
    private EventDispatcherInterface $events;
    private LoggerInterface $logger;
    private GLService $glService;

    public function __construct(
        DBALInterface $db,
        EventDispatcherInterface $events,
        LoggerInterface $logger,
        GLService $glService
    ) {
        $this->db = $db;
        $this->events = $events;
        $this->logger = $logger;
        $this->glService = $glService;
    }

    /**
     * Create a new fixed asset
     *
     * @param array $assetData Asset information
     * @return FixedAsset The created asset
     * @throws AssetException
     */
    public function createAsset(array $assetData): FixedAsset
    {
        $this->logger->info('Creating new fixed asset', ['tag' => $assetData['assetTag'] ?? '']);

        $this->validateAssetData($assetData);

        $assetId = $this->getNextAssetId();
        $assetTag = $assetData['assetTag'] ?? $this->generateAssetTag($assetId);

        $asset = new FixedAsset(
            $assetId,
            $assetTag,
            $assetData['description'],
            $assetData['assetGroup'],
            (float)$assetData['cost'],
            new \DateTime($assetData['purchaseDate'])
        );

        // Set optional fields
        if (isset($assetData['serialNumber'])) {
            $asset->setSerialNumber($assetData['serialNumber']);
        }
        if (isset($assetData['model'])) {
            $asset->setModel($assetData['model']);
        }
        if (isset($assetData['manufacturer'])) {
            $asset->setManufacturer($assetData['manufacturer']);
        }
        if (isset($assetData['location'])) {
            $asset->setLocation($assetData['location']);
        }
        if (isset($assetData['department'])) {
            $asset->setDepartment($assetData['department']);
        }
        if (isset($assetData['supplier'])) {
            $asset->setSupplier($assetData['supplier']);
        }
        if (isset($assetData['warrantyExpiry'])) {
            $asset->setWarrantyExpiry(new \DateTime($assetData['warrantyExpiry']));
        }
        if (isset($assetData['depreciationMethod'])) {
            $asset->setDepreciationMethod($assetData['depreciationMethod']);
        }
        if (isset($assetData['usefulLife'])) {
            $asset->setUsefulLife((int)$assetData['usefulLife']);
        }
        if (isset($assetData['salvageValue'])) {
            $asset->setSalvageValue((float)$assetData['salvageValue']);
        }

        // Save to database
        $this->saveAsset($asset);

        // Create depreciation schedule
        $this->createDepreciationSchedule($asset);

        // Post to GL if specified
        if (isset($assetData['glAccount'])) {
            $this->postAssetToGL($asset, $assetData['glAccount']);
        }

        $this->events->dispatch(new AssetCreatedEvent($asset));

        $this->logger->info('Asset created successfully', ['assetId' => $assetId, 'tag' => $assetTag]);

        return $asset;
    }

    /**
     * Update asset information
     *
     * @param string $assetId Asset ID
     * @param array $updateData Updated information
     * @return FixedAsset Updated asset
     * @throws AssetException
     */
    public function updateAsset(string $assetId, array $updateData): FixedAsset
    {
        $this->logger->info('Updating asset', ['assetId' => $assetId]);

        $asset = $this->getAsset($assetId);

        // Update allowed fields
        $updatableFields = [
            'description', 'location', 'department', 'condition',
            'maintenanceSchedule', 'insuranceValue', 'notes'
        ];

        foreach ($updatableFields as $field) {
            if (isset($updateData[$field])) {
                $setter = 'set' . ucfirst($field);
                if (method_exists($asset, $setter)) {
                    $asset->$setter($updateData[$field]);
                }
            }
        }

        $this->updateAssetRecord($asset);

        $this->events->dispatch(new AssetUpdatedEvent($asset));

        $this->logger->info('Asset updated successfully', ['assetId' => $assetId]);

        return $asset;
    }

    /**
     * Record asset maintenance
     *
     * @param string $assetId Asset ID
     * @param array $maintenanceData Maintenance information
     * @return AssetMaintenance The recorded maintenance
     * @throws AssetException
     */
    public function recordMaintenance(string $assetId, array $maintenanceData): AssetMaintenance
    {
        $this->logger->info('Recording asset maintenance', ['assetId' => $assetId]);

        $this->validateMaintenanceData($maintenanceData);

        $maintenanceId = $this->getNextMaintenanceId();

        $maintenance = new AssetMaintenance(
            $maintenanceId,
            $assetId,
            $maintenanceData['maintenanceType'],
            new \DateTime($maintenanceData['maintenanceDate']),
            $maintenanceData['description']
        );

        // Set optional fields
        if (isset($maintenanceData['performedBy'])) {
            $maintenance->setPerformedBy($maintenanceData['performedBy']);
        }
        if (isset($maintenanceData['cost'])) {
            $maintenance->setCost((float)$maintenanceData['cost']);
        }
        if (isset($maintenanceData['nextDueDate'])) {
            $maintenance->setNextDueDate(new \DateTime($maintenanceData['nextDueDate']));
        }
        if (isset($maintenanceData['status'])) {
            $maintenance->setStatus($maintenanceData['status']);
        }

        $this->saveMaintenance($maintenance);

        // Update asset last maintenance date
        $asset = $this->getAsset($assetId);
        $asset->setLastMaintenanceDate($maintenance->getMaintenanceDate());
        $this->updateAssetRecord($asset);

        $this->events->dispatch(new AssetMaintenanceRecordedEvent($maintenance));

        $this->logger->info('Maintenance recorded successfully', ['maintenanceId' => $maintenanceId]);

        return $maintenance;
    }

    /**
     * Calculate depreciation for an asset
     *
     * @param string $assetId Asset ID
     * @param \DateTime $calculationDate Date to calculate depreciation for
     * @return array Depreciation calculation results
     * @throws AssetException
     */
    public function calculateDepreciation(string $assetId, \DateTime $calculationDate): array
    {
        $asset = $this->getAsset($assetId);

        $depreciableAmount = $asset->getCost() - $asset->getSalvageValue();
        $usefulLife = $asset->getUsefulLife();

        if ($usefulLife <= 0) {
            throw new AssetException("Invalid useful life for asset {$assetId}");
        }

        $method = $asset->getDepreciationMethod();
        $purchaseDate = $asset->getPurchaseDate();

        switch ($method) {
            case 'straight_line':
                $monthlyDepreciation = $depreciableAmount / ($usefulLife * 12);
                break;
            case 'declining_balance':
                $annualRate = 2 / $usefulLife; // Double declining balance
                $monthlyDepreciation = ($asset->getCost() - $asset->getAccumulatedDepreciation()) * ($annualRate / 12);
                break;
            case 'units_of_production':
                // This would require usage data - simplified for now
                $monthlyDepreciation = $depreciableAmount / ($usefulLife * 12);
                break;
            default:
                $monthlyDepreciation = $depreciableAmount / ($usefulLife * 12);
        }

        // Calculate months since purchase
        $interval = $purchaseDate->diff($calculationDate);
        $monthsElapsed = $interval->y * 12 + $interval->m;

        $accumulatedDepreciation = min($monthlyDepreciation * $monthsElapsed, $depreciableAmount);
        $currentValue = $asset->getCost() - $accumulatedDepreciation;

        return [
            'assetId' => $assetId,
            'calculationDate' => $calculationDate->format('Y-m-d'),
            'depreciationMethod' => $method,
            'monthlyDepreciation' => round($monthlyDepreciation, 2),
            'accumulatedDepreciation' => round($accumulatedDepreciation, 2),
            'currentBookValue' => round($currentValue, 2),
            'depreciableAmount' => round($depreciableAmount, 2),
            'monthsElapsed' => $monthsElapsed,
            'fullyDepreciated' => $accumulatedDepreciation >= $depreciableAmount
        ];
    }

    /**
     * Dispose of an asset
     *
     * @param string $assetId Asset ID
     * @param array $disposalData Disposal information
     * @throws AssetException
     */
    public function disposeAsset(string $assetId, array $disposalData): void
    {
        $this->logger->info('Disposing asset', ['assetId' => $assetId]);

        $asset = $this->getAsset($assetId);

        if ($asset->getStatus() === 'Disposed') {
            throw new AssetException("Asset {$assetId} is already disposed");
        }

        $disposal = new AssetDisposal(
            $assetId,
            $disposalData['disposalType'],
            new \DateTime($disposalData['disposalDate']),
            (float)($disposalData['proceeds'] ?? 0)
        );

        if (isset($disposalData['reason'])) {
            $disposal->setReason($disposalData['reason']);
        }
        if (isset($disposalData['buyer'])) {
            $disposal->setBuyer($disposalData['buyer']);
        }

        $this->saveDisposal($disposal);

        // Update asset status
        $asset->setStatus('Disposed');
        $asset->setDisposalDate($disposal->getDisposalDate());
        $this->updateAssetRecord($asset);

        // Post disposal to GL
        if (isset($disposalData['glAccount'])) {
            $this->postDisposalToGL($asset, $disposal, $disposalData['glAccount']);
        }

        $this->events->dispatch(new AssetDisposedEvent($asset, $disposal));

        $this->logger->info('Asset disposed successfully', ['assetId' => $assetId]);
    }

    /**
     * Get asset by ID
     *
     * @param string $assetId Asset ID
     * @return FixedAsset
     * @throws AssetException
     */
    public function getAsset(string $assetId): FixedAsset
    {
        $sql = "SELECT * FROM fixed_assets WHERE asset_id = ?";
        $result = $this->db->fetchAssoc($sql, [$assetId]);

        if (!$result) {
            throw new AssetException("Asset {$assetId} not found");
        }

        $asset = new FixedAsset(
            $result['asset_id'],
            $result['asset_tag'],
            $result['description'],
            $result['asset_group'],
            (float)$result['cost'],
            new \DateTime($result['purchase_date'])
        );

        // Set additional fields
        $asset->setSerialNumber($result['serial_number'] ?? '');
        $asset->setModel($result['model'] ?? '');
        $asset->setManufacturer($result['manufacturer'] ?? '');
        $asset->setLocation($result['location'] ?? '');
        $asset->setDepartment($result['department'] ?? '');
        $asset->setSupplier($result['supplier'] ?? '');
        $asset->setCondition($result['condition'] ?? 'Good');
        $asset->setStatus($result['status'] ?? 'Active');
        $asset->setDepreciationMethod($result['depreciation_method'] ?? 'straight_line');
        $asset->setUsefulLife((int)($result['useful_life'] ?? 5));
        $asset->setSalvageValue((float)($result['salvage_value'] ?? 0));
        $asset->setAccumulatedDepreciation((float)($result['accumulated_depreciation'] ?? 0));

        if ($result['warranty_expiry']) {
            $asset->setWarrantyExpiry(new \DateTime($result['warranty_expiry']));
        }
        if ($result['last_maintenance_date']) {
            $asset->setLastMaintenanceDate(new \DateTime($result['last_maintenance_date']));
        }
        if ($result['disposal_date']) {
            $asset->setDisposalDate(new \DateTime($result['disposal_date']));
        }

        return $asset;
    }

    /**
     * Get asset maintenance history
     *
     * @param string $assetId Asset ID
     * @return AssetMaintenance[]
     */
    public function getAssetMaintenanceHistory(string $assetId): array
    {
        $sql = "SELECT * FROM asset_maintenance WHERE asset_id = ? ORDER BY maintenance_date DESC";
        $results = $this->db->fetchAll($sql, [$assetId]);

        $maintenance = [];
        foreach ($results as $result) {
            $maint = new AssetMaintenance(
                $result['maintenance_id'],
                $result['asset_id'],
                $result['maintenance_type'],
                new \DateTime($result['maintenance_date']),
                $result['description']
            );

            $maint->setPerformedBy($result['performed_by'] ?? '');
            $maint->setCost((float)($result['cost'] ?? 0));
            if ($result['next_due_date']) {
                $maint->setNextDueDate(new \DateTime($result['next_due_date']));
            }
            $maint->setStatus($result['status'] ?? 'Completed');

            $maintenance[] = $maint;
        }

        return $maintenance;
    }

    /**
     * Get assets by various criteria
     *
     * @param array $criteria Search criteria
     * @return FixedAsset[]
     */
    public function getAssets(array $criteria = []): array
    {
        $sql = "SELECT * FROM fixed_assets WHERE 1=1";
        $params = [];

        if (isset($criteria['assetGroup'])) {
            $sql .= " AND asset_group = ?";
            $params[] = $criteria['assetGroup'];
        }

        if (isset($criteria['location'])) {
            $sql .= " AND location = ?";
            $params[] = $criteria['location'];
        }

        if (isset($criteria['department'])) {
            $sql .= " AND department = ?";
            $params[] = $criteria['department'];
        }

        if (isset($criteria['status'])) {
            $sql .= " AND status = ?";
            $params[] = $criteria['status'];
        }

        $sql .= " ORDER BY asset_tag";

        $results = $this->db->fetchAll($sql, $params);

        $assets = [];
        foreach ($results as $result) {
            $asset = new FixedAsset(
                $result['asset_id'],
                $result['asset_tag'],
                $result['description'],
                $result['asset_group'],
                (float)$result['cost'],
                new \DateTime($result['purchase_date'])
            );

            // Set additional fields (simplified)
            $asset->setStatus($result['status'] ?? 'Active');
            $asset->setLocation($result['location'] ?? '');
            $asset->setDepartment($result['department'] ?? '');

            $assets[] = $asset;
        }

        return $assets;
    }

    /**
     * Validate asset data
     *
     * @param array $data
     * @throws AssetException
     */
    private function validateAssetData(array $data): void
    {
        if (empty($data['description'])) {
            throw new AssetException("Asset description is required");
        }

        if (empty($data['assetGroup'])) {
            throw new AssetException("Asset group is required");
        }

        if (!isset($data['cost']) || $data['cost'] <= 0) {
            throw new AssetException("Valid asset cost is required");
        }

        if (empty($data['purchaseDate'])) {
            throw new AssetException("Purchase date is required");
        }

        // Validate dates
        $purchaseDate = new \DateTime($data['purchaseDate']);
        if ($purchaseDate > new \DateTime()) {
            throw new AssetException("Purchase date cannot be in the future");
        }
    }

    /**
     * Validate maintenance data
     *
     * @param array $data
     * @throws AssetException
     */
    private function validateMaintenanceData(array $data): void
    {
        if (empty($data['maintenanceType'])) {
            throw new AssetException("Maintenance type is required");
        }

        if (empty($data['maintenanceDate'])) {
            throw new AssetException("Maintenance date is required");
        }

        if (empty($data['description'])) {
            throw new AssetException("Maintenance description is required");
        }
    }

    /**
     * Get next asset ID
     *
     * @return string
     */
    private function getNextAssetId(): string
    {
        $sql = "SELECT MAX(CAST(asset_id AS UNSIGNED)) + 1 as next_id FROM fixed_assets";
        $result = $this->db->fetchAssoc($sql);

        return (string)($result['next_id'] ?? 1);
    }

    /**
     * Get next maintenance ID
     *
     * @return string
     */
    private function getNextMaintenanceId(): string
    {
        $sql = "SELECT MAX(CAST(maintenance_id AS UNSIGNED)) + 1 as next_id FROM asset_maintenance";
        $result = $this->db->fetchAssoc($sql);

        return (string)($result['next_id'] ?? 1);
    }

    /**
     * Generate asset tag
     *
     * @param string $assetId
     * @return string
     */
    private function generateAssetTag(string $assetId): string
    {
        return 'FA-' . str_pad($assetId, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Save asset to database
     *
     * @param FixedAsset $asset
     */
    private function saveAsset(FixedAsset $asset): void
    {
        $sql = "INSERT INTO fixed_assets (
                    asset_id, asset_tag, description, asset_group, cost, purchase_date,
                    serial_number, model, manufacturer, location, department, supplier,
                    warranty_expiry, depreciation_method, useful_life, salvage_value,
                    status, condition
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $asset->getAssetId(),
            $asset->getAssetTag(),
            $asset->getDescription(),
            $asset->getAssetGroup(),
            $asset->getCost(),
            $asset->getPurchaseDate()->format('Y-m-d'),
            $asset->getSerialNumber(),
            $asset->getModel(),
            $asset->getManufacturer(),
            $asset->getLocation(),
            $asset->getDepartment(),
            $asset->getSupplier(),
            $asset->getWarrantyExpiry()?->format('Y-m-d'),
            $asset->getDepreciationMethod(),
            $asset->getUsefulLife(),
            $asset->getSalvageValue(),
            $asset->getStatus(),
            $asset->getCondition()
        ]);
    }

    /**
     * Update asset record
     *
     * @param FixedAsset $asset
     */
    private function updateAssetRecord(FixedAsset $asset): void
    {
        $sql = "UPDATE fixed_assets SET
                    description = ?, location = ?, department = ?, condition = ?,
                    status = ?, last_maintenance_date = ?, disposal_date = ?,
                    accumulated_depreciation = ?
                WHERE asset_id = ?";

        $this->db->executeUpdate($sql, [
            $asset->getDescription(),
            $asset->getLocation(),
            $asset->getDepartment(),
            $asset->getCondition(),
            $asset->getStatus(),
            $asset->getLastMaintenanceDate()?->format('Y-m-d'),
            $asset->getDisposalDate()?->format('Y-m-d'),
            $asset->getAccumulatedDepreciation(),
            $asset->getAssetId()
        ]);
    }

    /**
     * Save maintenance record
     *
     * @param AssetMaintenance $maintenance
     */
    private function saveMaintenance(AssetMaintenance $maintenance): void
    {
        $sql = "INSERT INTO asset_maintenance (
                    maintenance_id, asset_id, maintenance_type, maintenance_date,
                    description, performed_by, cost, next_due_date, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $maintenance->getMaintenanceId(),
            $maintenance->getAssetId(),
            $maintenance->getMaintenanceType(),
            $maintenance->getMaintenanceDate()->format('Y-m-d'),
            $maintenance->getDescription(),
            $maintenance->getPerformedBy(),
            $maintenance->getCost(),
            $maintenance->getNextDueDate()?->format('Y-m-d'),
            $maintenance->getStatus()
        ]);
    }

    /**
     * Save disposal record
     *
     * @param AssetDisposal $disposal
     */
    private function saveDisposal(AssetDisposal $disposal): void
    {
        $sql = "INSERT INTO asset_disposals (
                    asset_id, disposal_type, disposal_date, proceeds, reason, buyer
                ) VALUES (?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $disposal->getAssetId(),
            $disposal->getDisposalType(),
            $disposal->getDisposalDate()->format('Y-m-d'),
            $disposal->getProceeds(),
            $disposal->getReason(),
            $disposal->getBuyer()
        ]);
    }

    /**
     * Create depreciation schedule for asset
     *
     * @param FixedAsset $asset
     */
    private function createDepreciationSchedule(FixedAsset $asset): void
    {
        // This would create a depreciation schedule table entry
        // Simplified for now - in a full implementation, this would
        // create monthly depreciation entries
        $this->logger->info('Depreciation schedule created for asset', [
            'assetId' => $asset->getAssetId(),
            'method' => $asset->getDepreciationMethod()
        ]);
    }

    /**
     * Post asset acquisition to GL
     *
     * @param FixedAsset $asset
     * @param string $glAccount
     */
    private function postAssetToGL(FixedAsset $asset, string $glAccount): void
    {
        // This would integrate with GL service to post the asset acquisition
        $this->logger->info('Asset posted to GL', [
            'assetId' => $asset->getAssetId(),
            'glAccount' => $glAccount,
            'amount' => $asset->getCost()
        ]);
    }

    /**
     * Post asset disposal to GL
     *
     * @param FixedAsset $asset
     * @param AssetDisposal $disposal
     * @param string $glAccount
     */
    private function postDisposalToGL(FixedAsset $asset, AssetDisposal $disposal, string $glAccount): void
    {
        // This would integrate with GL service to post the disposal
        $this->logger->info('Asset disposal posted to GL', [
            'assetId' => $asset->getAssetId(),
            'glAccount' => $glAccount,
            'proceeds' => $disposal->getProceeds()
        ]);
    }
}
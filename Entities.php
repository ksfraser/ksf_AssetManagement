<?php
/**
 * FrontAccounting Asset Management Entities
 *
 * Data models for fixed asset management functionality.
 *
 * @package FA\Modules\AssetManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\AssetManagement;

/**
 * Fixed Asset Entity
 *
 * Represents a fixed asset with depreciation and maintenance tracking
 */
class FixedAsset
{
    private string $assetId;
    private string $assetTag;
    private string $description;
    private string $assetGroup;
    private float $cost;
    private \DateTime $purchaseDate;
    private ?string $serialNumber = null;
    private ?string $model = null;
    private ?string $manufacturer = null;
    private ?string $location = null;
    private ?string $department = null;
    private ?string $supplier = null;
    private ?\DateTime $warrantyExpiry = null;
    private ?\DateTime $lastMaintenanceDate = null;
    private ?\DateTime $disposalDate = null;
    private string $depreciationMethod = 'straight_line';
    private int $usefulLife = 5;
    private float $salvageValue = 0.0;
    private float $accumulatedDepreciation = 0.0;
    private string $status = 'Active';
    private string $condition = 'Good';
    private ?string $maintenanceSchedule = null;
    private ?float $insuranceValue = null;
    private ?string $notes = null;

    public function __construct(
        string $assetId,
        string $assetTag,
        string $description,
        string $assetGroup,
        float $cost,
        \DateTime $purchaseDate
    ) {
        $this->assetId = $assetId;
        $this->assetTag = $assetTag;
        $this->description = $description;
        $this->assetGroup = $assetGroup;
        $this->cost = $cost;
        $this->purchaseDate = $purchaseDate;
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getAssetTag(): string
    {
        return $this->assetTag;
    }

    public function setAssetTag(string $assetTag): void
    {
        $this->assetTag = $assetTag;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getAssetGroup(): string
    {
        return $this->assetGroup;
    }

    public function setAssetGroup(string $assetGroup): void
    {
        $this->assetGroup = $assetGroup;
    }

    public function getCost(): float
    {
        return $this->cost;
    }

    public function setCost(float $cost): void
    {
        $this->cost = $cost;
    }

    public function getPurchaseDate(): \DateTime
    {
        return $this->purchaseDate;
    }

    public function setPurchaseDate(\DateTime $purchaseDate): void
    {
        $this->purchaseDate = $purchaseDate;
    }

    public function getSerialNumber(): ?string
    {
        return $this->serialNumber;
    }

    public function setSerialNumber(?string $serialNumber): void
    {
        $this->serialNumber = $serialNumber;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): void
    {
        $this->model = $model;
    }

    public function getManufacturer(): ?string
    {
        return $this->manufacturer;
    }

    public function setManufacturer(?string $manufacturer): void
    {
        $this->manufacturer = $manufacturer;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): void
    {
        $this->location = $location;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(?string $department): void
    {
        $this->department = $department;
    }

    public function getSupplier(): ?string
    {
        return $this->supplier;
    }

    public function setSupplier(?string $supplier): void
    {
        $this->supplier = $supplier;
    }

    public function getWarrantyExpiry(): ?\DateTime
    {
        return $this->warrantyExpiry;
    }

    public function setWarrantyExpiry(?\DateTime $warrantyExpiry): void
    {
        $this->warrantyExpiry = $warrantyExpiry;
    }

    public function getLastMaintenanceDate(): ?\DateTime
    {
        return $this->lastMaintenanceDate;
    }

    public function setLastMaintenanceDate(?\DateTime $lastMaintenanceDate): void
    {
        $this->lastMaintenanceDate = $lastMaintenanceDate;
    }

    public function getDisposalDate(): ?\DateTime
    {
        return $this->disposalDate;
    }

    public function setDisposalDate(?\DateTime $disposalDate): void
    {
        $this->disposalDate = $disposalDate;
    }

    public function getDepreciationMethod(): string
    {
        return $this->depreciationMethod;
    }

    public function setDepreciationMethod(string $depreciationMethod): void
    {
        $this->depreciationMethod = $depreciationMethod;
    }

    public function getUsefulLife(): int
    {
        return $this->usefulLife;
    }

    public function setUsefulLife(int $usefulLife): void
    {
        $this->usefulLife = $usefulLife;
    }

    public function getSalvageValue(): float
    {
        return $this->salvageValue;
    }

    public function setSalvageValue(float $salvageValue): void
    {
        $this->salvageValue = $salvageValue;
    }

    public function getAccumulatedDepreciation(): float
    {
        return $this->accumulatedDepreciation;
    }

    public function setAccumulatedDepreciation(float $accumulatedDepreciation): void
    {
        $this->accumulatedDepreciation = $accumulatedDepreciation;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getCondition(): string
    {
        return $this->condition;
    }

    public function setCondition(string $condition): void
    {
        $this->condition = $condition;
    }

    public function getMaintenanceSchedule(): ?string
    {
        return $this->maintenanceSchedule;
    }

    public function setMaintenanceSchedule(?string $maintenanceSchedule): void
    {
        $this->maintenanceSchedule = $maintenanceSchedule;
    }

    public function getInsuranceValue(): ?float
    {
        return $this->insuranceValue;
    }

    public function setInsuranceValue(?float $insuranceValue): void
    {
        $this->insuranceValue = $insuranceValue;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    /**
     * Get current book value
     *
     * @return float
     */
    public function getCurrentBookValue(): float
    {
        return $this->cost - $this->accumulatedDepreciation;
    }

    /**
     * Get depreciable amount
     *
     * @return float
     */
    public function getDepreciableAmount(): float
    {
        return $this->cost - $this->salvageValue;
    }

    /**
     * Check if asset is under warranty
     *
     * @return bool
     */
    public function isUnderWarranty(): bool
    {
        if (!$this->warrantyExpiry) {
            return false;
        }

        return $this->warrantyExpiry > new \DateTime();
    }

    /**
     * Check if asset is fully depreciated
     *
     * @return bool
     */
    public function isFullyDepreciated(): bool
    {
        return $this->accumulatedDepreciation >= $this->getDepreciableAmount();
    }

    /**
     * Get asset age in years
     *
     * @return float
     */
    public function getAgeInYears(): float
    {
        $now = new \DateTime();
        $interval = $this->purchaseDate->diff($now);
        return $interval->y + ($interval->m / 12) + ($interval->d / 365.25);
    }
}

/**
 * Asset Maintenance Entity
 *
 * Represents maintenance performed on an asset
 */
class AssetMaintenance
{
    private string $maintenanceId;
    private string $assetId;
    private string $maintenanceType;
    private \DateTime $maintenanceDate;
    private string $description;
    private ?string $performedBy = null;
    private float $cost = 0.0;
    private ?\DateTime $nextDueDate = null;
    private string $status = 'Completed';

    public function __construct(
        string $maintenanceId,
        string $assetId,
        string $maintenanceType,
        \DateTime $maintenanceDate,
        string $description
    ) {
        $this->maintenanceId = $maintenanceId;
        $this->assetId = $assetId;
        $this->maintenanceType = $maintenanceType;
        $this->maintenanceDate = $maintenanceDate;
        $this->description = $description;
    }

    public function getMaintenanceId(): string
    {
        return $this->maintenanceId;
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getMaintenanceType(): string
    {
        return $this->maintenanceType;
    }

    public function setMaintenanceType(string $maintenanceType): void
    {
        $this->maintenanceType = $maintenanceType;
    }

    public function getMaintenanceDate(): \DateTime
    {
        return $this->maintenanceDate;
    }

    public function setMaintenanceDate(\DateTime $maintenanceDate): void
    {
        $this->maintenanceDate = $maintenanceDate;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getPerformedBy(): ?string
    {
        return $this->performedBy;
    }

    public function setPerformedBy(?string $performedBy): void
    {
        $this->performedBy = $performedBy;
    }

    public function getCost(): float
    {
        return $this->cost;
    }

    public function setCost(float $cost): void
    {
        $this->cost = $cost;
    }

    public function getNextDueDate(): ?\DateTime
    {
        return $this->nextDueDate;
    }

    public function setNextDueDate(?\DateTime $nextDueDate): void
    {
        $this->nextDueDate = $nextDueDate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    /**
     * Check if maintenance is overdue
     *
     * @return bool
     */
    public function isOverdue(): bool
    {
        if (!$this->nextDueDate) {
            return false;
        }

        return $this->nextDueDate < new \DateTime() && $this->status !== 'Completed';
    }
}

/**
 * Asset Disposal Entity
 *
 * Represents the disposal of a fixed asset
 */
class AssetDisposal
{
    private string $assetId;
    private string $disposalType;
    private \DateTime $disposalDate;
    private float $proceeds = 0.0;
    private ?string $reason = null;
    private ?string $buyer = null;

    public function __construct(
        string $assetId,
        string $disposalType,
        \DateTime $disposalDate,
        float $proceeds = 0.0
    ) {
        $this->assetId = $assetId;
        $this->disposalType = $disposalType;
        $this->disposalDate = $disposalDate;
        $this->proceeds = $proceeds;
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getDisposalType(): string
    {
        return $this->disposalType;
    }

    public function setDisposalType(string $disposalType): void
    {
        $this->disposalType = $disposalType;
    }

    public function getDisposalDate(): \DateTime
    {
        return $this->disposalDate;
    }

    public function setDisposalDate(\DateTime $disposalDate): void
    {
        $this->disposalDate = $disposalDate;
    }

    public function getProceeds(): float
    {
        return $this->proceeds;
    }

    public function setProceeds(float $proceeds): void
    {
        $this->proceeds = $proceeds;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): void
    {
        $this->reason = $reason;
    }

    public function getBuyer(): ?string
    {
        return $this->buyer;
    }

    public function setBuyer(?string $buyer): void
    {
        $this->buyer = $buyer;
    }

    /**
     * Check if disposal was profitable
     *
     * @param float $bookValue Book value at disposal
     * @return bool
     */
    public function isProfitable(float $bookValue): bool
    {
        return $this->proceeds > $bookValue;
    }

    /**
     * Get gain/loss on disposal
     *
     * @param float $bookValue Book value at disposal
     * @return float
     */
    public function getGainLoss(float $bookValue): float
    {
        return $this->proceeds - $bookValue;
    }
}
# Asset Management Module for FrontAccounting

Complete fixed asset management with depreciation, maintenance, and lifecycle tracking based on modern accounting standards.

## Features

- **Asset Register**: Comprehensive asset database with categorization and tagging
- **Depreciation Management**: Multiple depreciation methods (Straight-line, Declining balance, Units of production)
- **Maintenance Tracking**: Preventive and corrective maintenance scheduling and recording
- **Asset Lifecycle**: Complete asset lifecycle from acquisition to disposal
- **Location & Department Tracking**: Asset location and departmental assignment
- **Financial Integration**: GL integration for asset acquisitions and disposals
- **Warranty Management**: Warranty tracking and expiration alerts
- **Insurance Tracking**: Insurance value and coverage management
- **Reporting**: Comprehensive asset reports and analytics
- **Audit Trail**: Complete audit trail for compliance and regulatory requirements

## Architecture

### Core Components

- **AssetService.php**: Main asset management service with full CRUD operations
- **Entities.php**: Entity classes (FixedAsset, AssetMaintenance, AssetDisposal)
- **Events.php**: PSR-14 compatible event classes for extensibility
- **AssetException.php**: Module-specific exceptions

### Key Services

```php
// Asset Management Service
$assetService = new AssetService($db, $events, $logger, $glService);

// Create a fixed asset
$asset = $assetService->createAsset([
    'assetTag' => 'COMP-001',
    'description' => 'Dell Latitude Laptop',
    'assetGroup' => 'Computer Equipment',
    'cost' => 1200.00,
    'purchaseDate' => '2024-01-15',
    'serialNumber' => 'DELL123456',
    'manufacturer' => 'Dell Inc.',
    'model' => 'Latitude 5420',
    'location' => 'Main Office',
    'department' => 'IT',
    'supplier' => 'Dell Computers',
    'warrantyExpiry' => '2027-01-15',
    'depreciationMethod' => 'straight_line',
    'usefulLife' => 3,
    'salvageValue' => 100.00
]);

// Record maintenance
$maintenance = $assetService->recordMaintenance('1', [
    'maintenanceType' => 'Preventive',
    'maintenanceDate' => '2024-06-15',
    'description' => 'Annual maintenance and cleaning',
    'performedBy' => 'John Smith',
    'cost' => 150.00,
    'nextDueDate' => '2025-06-15',
    'status' => 'Completed'
]);

// Calculate depreciation
$depreciation = $assetService->calculateDepreciation('1', new DateTime('2024-12-31'));

// Dispose of asset
$assetService->disposeAsset('1', [
    'disposalType' => 'Sale',
    'disposalDate' => '2024-12-31',
    'proceeds' => 300.00,
    'reason' => 'End of useful life',
    'buyer' => 'ABC Recycling'
]);
```

## Requirements

- FrontAccounting 2.4+
- PHP 8.0+
- PSR-14 Event Dispatcher
- Doctrine DBAL
- PSR-3 Logger
- GL Service integration

## Installation

1. Ensure the module directory is in `modules/AssetManagement/`
2. The module will auto-register through FA's module system
3. Required database tables are created automatically during first use

## Usage

### Creating Assets

```php
// Get service instance
$assetService = $fa->getModule('AssetManagement')->getAssetService();

// Create a new asset
$assetData = [
    'description' => 'Company Vehicle - Ford F150',
    'assetGroup' => 'Vehicles',
    'cost' => 35000.00,
    'purchaseDate' => '2024-03-01',
    'serialNumber' => '1FTFW1ET8DFC12345',
    'manufacturer' => 'Ford Motor Company',
    'model' => 'F-150 XL',
    'location' => 'Fleet Garage',
    'department' => 'Operations',
    'supplier' => 'Local Ford Dealer',
    'depreciationMethod' => 'declining_balance',
    'usefulLife' => 5,
    'salvageValue' => 5000.00,
    'insuranceValue' => 35000.00
];

$asset = $assetService->createAsset($assetData);
echo "Asset created with ID: " . $asset->getAssetId();
```

### Asset Maintenance Management

```php
// Record preventive maintenance
$maintenanceData = [
    'maintenanceType' => 'Preventive',
    'maintenanceDate' => date('Y-m-d'),
    'description' => 'Oil change and tire rotation',
    'performedBy' => 'Joe Mechanic',
    'cost' => 85.00,
    'nextDueDate' => date('Y-m-d', strtotime('+3 months')),
    'status' => 'Completed'
];

$maintenance = $assetService->recordMaintenance($asset->getAssetId(), $maintenanceData);

// Get maintenance history
$history = $assetService->getAssetMaintenanceHistory($asset->getAssetId());
```

### Depreciation Calculations

```php
// Calculate depreciation for a specific date
$calculationDate = new DateTime('2024-12-31');
$depreciation = $assetService->calculateDepreciation($asset->getAssetId(), $calculationDate);

echo "Monthly Depreciation: $" . number_format($depreciation['monthlyDepreciation'], 2) . "\n";
echo "Accumulated Depreciation: $" . number_format($depreciation['accumulatedDepreciation'], 2) . "\n";
echo "Current Book Value: $" . number_format($depreciation['currentBookValue'], 2) . "\n";
```

### Asset Queries and Reporting

```php
// Get all assets in a department
$itAssets = $assetService->getAssets([
    'department' => 'IT',
    'status' => 'Active'
]);

// Get assets by location
$officeAssets = $assetService->getAssets([
    'location' => 'Main Office'
]);

// Get assets in a specific group
$computerAssets = $assetService->getAssets([
    'assetGroup' => 'Computer Equipment'
]);
```

### Asset Disposal

```php
// Dispose of an asset
$disposalData = [
    'disposalType' => 'Sale',
    'disposalDate' => '2024-12-31',
    'proceeds' => 2500.00,
    'reason' => 'Upgrade to newer model',
    'buyer' => 'Tech Surplus Inc.'
];

$assetService->disposeAsset($asset->getAssetId(), $disposalData);
```

## Database Tables

The module creates and integrates with the following tables:

### Fixed Assets Table
```sql
CREATE TABLE fixed_assets (
    asset_id VARCHAR(20) PRIMARY KEY,
    asset_tag VARCHAR(50) UNIQUE NOT NULL,
    description VARCHAR(255) NOT NULL,
    asset_group VARCHAR(100) NOT NULL,
    cost DECIMAL(12,2) NOT NULL,
    purchase_date DATE NOT NULL,
    serial_number VARCHAR(100),
    model VARCHAR(100),
    manufacturer VARCHAR(100),
    location VARCHAR(100),
    department VARCHAR(100),
    supplier VARCHAR(100),
    warranty_expiry DATE,
    last_maintenance_date DATE,
    disposal_date DATE,
    depreciation_method VARCHAR(20) DEFAULT 'straight_line',
    useful_life INT DEFAULT 5,
    salvage_value DECIMAL(12,2) DEFAULT 0.00,
    accumulated_depreciation DECIMAL(12,2) DEFAULT 0.00,
    status VARCHAR(20) DEFAULT 'Active',
    condition VARCHAR(20) DEFAULT 'Good',
    maintenance_schedule VARCHAR(100),
    insurance_value DECIMAL(12,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Asset Maintenance Table
```sql
CREATE TABLE asset_maintenance (
    maintenance_id VARCHAR(20) PRIMARY KEY,
    asset_id VARCHAR(20) NOT NULL,
    maintenance_type VARCHAR(50) NOT NULL,
    maintenance_date DATE NOT NULL,
    description TEXT NOT NULL,
    performed_by VARCHAR(100),
    cost DECIMAL(10,2) DEFAULT 0.00,
    next_due_date DATE,
    status VARCHAR(20) DEFAULT 'Completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES fixed_assets(asset_id) ON DELETE CASCADE
);
```

### Asset Disposals Table
```sql
CREATE TABLE asset_disposals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_id VARCHAR(20) NOT NULL,
    disposal_type VARCHAR(50) NOT NULL,
    disposal_date DATE NOT NULL,
    proceeds DECIMAL(12,2) DEFAULT 0.00,
    reason VARCHAR(255),
    buyer VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES fixed_assets(asset_id) ON DELETE CASCADE
);
```

## Depreciation Methods

### Straight-Line Depreciation
- Equal depreciation amount each period
- Formula: (Cost - Salvage Value) / Useful Life
- Best for assets with consistent usage

### Declining Balance Depreciation
- Higher depreciation in early years
- Formula: Book Value × (2 / Useful Life) for double declining
- Best for assets that lose value quickly

### Units of Production
- Depreciation based on actual usage
- Formula: (Cost - Salvage Value) / Total Expected Units × Actual Units
- Best for assets with variable usage

## Integration Points

### Events
- `AssetCreatedEvent`: Fired when asset is created
- `AssetUpdatedEvent`: Fired when asset is updated
- `AssetMaintenanceRecordedEvent`: Fired when maintenance is recorded
- `AssetDisposedEvent`: Fired when asset is disposed
- `DepreciationCalculatedEvent`: Fired when depreciation is calculated

### Services
- **GL Service**: Automatic posting of asset acquisitions and disposals
- **Inventory Service**: Integration with inventory for asset components
- **Reporting Service**: Asset reports and analytics
- **Audit Service**: Complete audit trail for compliance

## Asset Lifecycle

1. **Acquisition**: Asset purchase and registration
2. **Deployment**: Asset assignment to location/department
3. **Maintenance**: Regular maintenance and repairs
4. **Depreciation**: Ongoing depreciation calculations
5. **Revaluation**: Periodic asset revaluation if needed
6. **Disposal**: Asset disposal when no longer needed

## Reporting and Analytics

### Standard Reports
- Asset Register (complete asset listing)
- Depreciation Schedule
- Maintenance History
- Asset by Location/Department
- Disposal Report
- Insurance Report

### Analytics
- Asset utilization rates
- Maintenance cost analysis
- Depreciation trends
- Asset age analysis
- ROI calculations

## Security and Permissions

- Role-based access control for asset operations
- Audit trail for all asset changes
- Approval workflows for high-value assets
- Restricted access to disposal operations

## Future Enhancements

- **IoT Integration**: Sensor-based asset monitoring
- **Predictive Maintenance**: AI-powered maintenance scheduling
- **Barcode/RFID**: Automated asset tracking
- **Mobile App**: Field technician asset management
- **Lease Management**: Operating lease tracking
- **Insurance Integration**: Automated insurance management
- **GIS Integration**: Geographic asset mapping
- **Sustainability Tracking**: Environmental impact monitoring
- **Blockchain**: Immutable asset ownership records
- **AI Valuation**: Automated asset valuation
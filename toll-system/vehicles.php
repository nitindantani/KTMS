<?php
/**
 * TollTrack Pro — Vehicle Management Page
 */

require_once 'config/auth.php';
require_once 'config/db.php';
require_once 'controllers/VehicleController.php';

requireAuth();

$user = getCurrentUser();
$csrf_token = generateCsrfToken();
$vehicleController = new VehicleController();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');

    $action = sanitize($_POST['action']);
    $result = [];

    try {
        switch ($action) {
            case 'get_vehicles':
                $page = (int)($_POST['page'] ?? 1);
                $filters = [
                    'search' => sanitize($_POST['search'] ?? ''),
                    'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
                    'is_exempt' => sanitize($_POST['is_exempt'] ?? '')
                ];
                $result = $vehicleController->getAll($filters, $page, 20);
                echo json_encode(['success' => true, 'data' => $result]);
                break;

            case 'add_vehicle':
                if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception('Invalid CSRF token');
                }

                $vehicleId = $vehicleController->create([
                    'reg_number' => sanitize($_POST['reg_number'] ?? ''),
                    'owner_name' => sanitize($_POST['owner_name'] ?? ''),
                    'owner_phone' => sanitize($_POST['owner_phone'] ?? ''),
                    'owner_email' => sanitize($_POST['owner_email'] ?? ''),
                    'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
                    'fastag_id' => sanitize($_POST['fastag_id'] ?? ''),
                    'is_exempt' => (int)($_POST['is_exempt'] ?? 0),
                    'exempt_reason' => sanitize($_POST['exempt_reason'] ?? '')
                ]);

                if ($vehicleId) {
                    echo json_encode(['success' => true, 'message' => 'Vehicle added successfully', 'vehicle_id' => $vehicleId]);
                } else {
                    throw new Exception('Failed to add vehicle');
                }
                break;

            case 'edit_vehicle':
                if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception('Invalid CSRF token');
                }

                $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
                if ($vehicleId <= 0) {
                    throw new Exception('Invalid vehicle ID');
                }

                $updated = $vehicleController->update($vehicleId, [
                    'owner_name' => sanitize($_POST['owner_name'] ?? ''),
                    'owner_phone' => sanitize($_POST['owner_phone'] ?? ''),
                    'owner_email' => sanitize($_POST['owner_email'] ?? ''),
                    'fastag_id' => sanitize($_POST['fastag_id'] ?? ''),
                    'is_exempt' => (int)($_POST['is_exempt'] ?? 0),
                    'exempt_reason' => sanitize($_POST['exempt_reason'] ?? '')
                ]);

                if ($updated) {
                    echo json_encode(['success' => true, 'message' => 'Vehicle updated successfully']);
                } else {
                    throw new Exception('Failed to update vehicle');
                }
                break;

            case 'delete_vehicle':
                if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception('Invalid CSRF token');
                }

                $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
                if ($vehicleId <= 0) {
                    throw new Exception('Invalid vehicle ID');
                }

                if ($vehicleController->delete($vehicleId)) {
                    echo json_encode(['success' => true, 'message' => 'Vehicle deleted successfully']);
                } else {
                    throw new Exception('Failed to delete vehicle');
                }
                break;

            case 'get_vehicle':
                $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
                if ($vehicleId <= 0) {
                    throw new Exception('Invalid vehicle ID');
                }

                $vehicle = $vehicleController->getById($vehicleId);
                if ($vehicle) {
                    echo json_encode(['success' => true, 'data' => $vehicle]);
                } else {
                    throw new Exception('Vehicle not found');
                }
                break;

            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Management — TollTrack Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --accent: #f5a623;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --border: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }

        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 20px 0;
            height: 100vh;
            position: sticky;
            top: 0;
            overflow-y: auto;
        }

        .sidebar-logo {
            padding: 0 20px 30px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .logo-text {
            font-size: 16px;
            font-weight: bold;
            color: var(--accent);
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: var(--muted);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item:hover {
            color: var(--text);
            background: rgba(255, 255, 255, 0.05);
            border-left-color: var(--accent);
        }

        .nav-item.active {
            color: var(--accent);
            background: rgba(245, 166, 35, 0.1);
            border-left-color: var(--accent);
        }

        .main-content {
            padding: 40px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 28px;
            font-weight: bold;
        }

        .btn-primary {
            background: var(--accent);
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 166, 35, 0.3);
        }

        .filter-section {
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 8px 12px;
            border-radius: 4px;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--accent);
            color: var(--text);
            box-shadow: 0 0 0 3px rgba(245, 166, 35, 0.1);
        }

        .table {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
        }

        .table thead th {
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: var(--muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            padding: 15px;
        }

        .table tbody td {
            border: none;
            border-top: 1px solid var(--border);
            padding: 12px 15px;
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-sm {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--muted);
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 12px;
        }

        .btn-sm:hover {
            color: var(--accent);
            border-color: var(--accent);
        }

        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge.exempt {
            background: rgba(107, 114, 128, 0.2);
            color: #9ca3af;
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }

        .modal-title {
            font-size: 20px;
            font-weight: bold;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--muted);
            cursor: pointer;
            transition: all 0.3s;
        }

        .modal-close:hover {
            color: var(--text);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            text-transform: uppercase;
            color: var(--muted);
            font-weight: 600;
        }

        .form-control, .form-select {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 10px;
            border-radius: 4px;
        }

        .form-select {
            cursor: pointer;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px solid var(--border);
        }

        .btn-submit {
            flex: 1;
            background: var(--accent);
            border: none;
            color: white;
            padding: 10px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-cancel {
            flex: 1;
            background: transparent;
            border: 1px solid var(--border);
            color: var(--muted);
            padding: 10px;
            border-radius: 4px;
            cursor: pointer;
        }

        @media (max-width: 1200px) {
            .layout { grid-template-columns: 1fr; }
            .sidebar { display: none; }
        }
    </style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-text">📍 TOLLTRACK PRO</div>
        </div>

        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="vehicles.php" class="nav-item active">
            <i class="fas fa-car"></i> Vehicles
        </a>
        <a href="payments.php" class="nav-item">
            <i class="fas fa-money-bill"></i> Payments
        </a>
        <a href="booths.php" class="nav-item">
            <i class="fas fa-store"></i> Booths
        </a>
        <a href="reports.php" class="nav-item">
            <i class="fas fa-file-chart-line"></i> Reports
        </a>
        <a href="logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Vehicle Management</h1>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Vehicle
            </button>
        </div>

        <!-- FILTERS -->
        <div class="filter-section">
            <input type="text" id="searchInput" class="form-control" placeholder="Search by reg. or name..." onkeyup="loadVehicles()">

            <select id="typeFilter" class="form-control" onchange="loadVehicles()">
                <option value="">All Types</option>
                <option value="2w">2-Wheeler</option>
                <option value="car">Car/Jeep/Van</option>
                <option value="lcv">LCV</option>
                <option value="bus">Bus</option>
                <option value="truck3">Truck (3-axle)</option>
                <option value="truck4">Truck (4+ axle)</option>
                <option value="oversized">Oversized</option>
            </select>

            <select id="exemptFilter" class="form-control" onchange="loadVehicles()">
                <option value="">All Vehicles</option>
                <option value="0">Non-Exempt</option>
                <option value="1">Exempt Only</option>
            </select>

            <button class="btn btn-primary" onclick="loadVehicles()" style="width: 100%;">
                <i class="fas fa-sync"></i> Refresh
            </button>
        </div>

        <!-- TABLE -->
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Registration</th>
                    <th>Owner Name</th>
                    <th>Type</th>
                    <th>FASTag</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="vehicleTableBody">
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--muted);">Loading...</td>
                </tr>
            </tbody>
        </table>

        <!-- PAGINATION -->
        <nav aria-label="Page navigation">
            <ul class="pagination" id="pagination" style="margin-top: 20px; justify-content: center;">
            </ul>
        </nav>
    </main>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal" id="vehicleModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title" id="modalTitle">Add New Vehicle</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>

        <form id="vehicleForm" onsubmit="submitVehicle(event)">
            <input type="hidden" name="action" id="formAction" value="add_vehicle">
            <input type="hidden" name="vehicle_id" id="vehicleId">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

            <div class="form-group">
                <label class="form-label">Registration Number</label>
                <input type="text" name="reg_number" id="regNumber" class="form-control" placeholder="e.g., DL01AB1234" required oninput="this.value = this.value.toUpperCase()">
            </div>

            <div class="form-group">
                <label class="form-label">Owner Name</label>
                <input type="text" name="owner_name" id="ownerName" class="form-control" placeholder="Full name" required>
            </div>

            <div class="form-group">
                <label class="form-label">Owner Phone</label>
                <input type="tel" name="owner_phone" id="ownerPhone" class="form-control" placeholder="10-digit number" required pattern="[0-9]{10}">
            </div>

            <div class="form-group">
                <label class="form-label">Owner Email</label>
                <input type="email" name="owner_email" id="ownerEmail" class="form-control" placeholder="email@example.com">
            </div>

            <div class="form-group">
                <label class="form-label">Vehicle Type</label>
                <select name="vehicle_type" id="vehicleType" class="form-select" required>
                    <option value="">Select type...</option>
                    <option value="2w">2-Wheeler</option>
                    <option value="car">Car/Jeep/Van</option>
                    <option value="lcv">LCV</option>
                    <option value="bus">Bus</option>
                    <option value="truck3">Truck (3-axle)</option>
                    <option value="truck4">Truck (4+ axle)</option>
                    <option value="oversized">Oversized</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">FASTag ID (Optional)</label>
                <input type="text" name="fastag_id" id="fastagId" class="form-control" placeholder="FT000001">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <input type="checkbox" name="is_exempt" id="isExempt" onchange="toggleExemptReason()"> Mark as Exempt
                </label>
            </div>

            <div class="form-group" id="exemptReasonGroup" style="display: none;">
                <label class="form-label">Exempt Reason</label>
                <input type="text" name="exempt_reason" id="exemptReason" class="form-control" placeholder="e.g., Government vehicle">
            </div>

            <div class="modal-buttons">
                <button type="submit" class="btn-submit">Save Vehicle</button>
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let currentPage = 1;

function loadVehicles(page = 1) {
    currentPage = page;

    const formData = new FormData();
    formData.append('action', 'get_vehicles');
    formData.append('page', page);
    formData.append('search', document.getElementById('searchInput').value);
    formData.append('vehicle_type', document.getElementById('typeFilter').value);
    formData.append('is_exempt', document.getElementById('exemptFilter').value);

    fetch('vehicles.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderVehicles(data.data);
            }
        })
        .catch(error => console.error('Error:', error));
}

function renderVehicles(result) {
    const tbody = document.getElementById('vehicleTableBody');
    const vehicles = result.data;

    let html = '';
    vehicles.forEach((vehicle, index) => {
        html += `
            <tr>
                <td>${vehicle.vehicle_id}</td>
                <td><strong>${vehicle.reg_number}</strong></td>
                <td>${vehicle.owner_name}</td>
                <td><span class="badge" style="background: rgba(88, 166, 255, 0.2); color: #3b82f6;">${vehicle.vehicle_type.toUpperCase()}</span></td>
                <td>${vehicle.fastag_id || '-'}</td>
                <td>${vehicle.is_exempt ? '<span class="badge exempt">Exempt</span>' : '<span class="badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">Active</span>'}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-sm" onclick="openEditModal(${vehicle.vehicle_id})">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn-sm" onclick="deleteVehicle(${vehicle.vehicle_id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html || '<tr><td colspan="7" style="text-align: center; color: var(--muted);">No vehicles found</td></tr>';

    // Render pagination
    renderPagination(result.page, result.pages);
}

function renderPagination(currentPage, totalPages) {
    const pagination = document.getElementById('pagination');
    let html = '';

    if (currentPage > 1) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadVehicles(1)">First</a></li>`;
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadVehicles(${currentPage - 1})">Previous</a></li>`;
    }

    html += `<li class="page-item active"><span class="page-link">${currentPage} / ${totalPages}</span></li>`;

    if (currentPage < totalPages) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadVehicles(${currentPage + 1})">Next</a></li>`;
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadVehicles(${totalPages})">Last</a></li>`;
    }

    pagination.innerHTML = html;
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Vehicle';
    document.getElementById('formAction').value = 'add_vehicle';
    document.getElementById('vehicleForm').reset();
    document.getElementById('regNumber').disabled = false;
    document.getElementById('vehicleModal').classList.add('active');
}

function openEditModal(vehicleId) {
    const formData = new FormData();
    formData.append('action', 'get_vehicle');
    formData.append('vehicle_id', vehicleId);

    fetch('vehicles.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const vehicle = data.data;
                document.getElementById('modalTitle').textContent = 'Edit Vehicle';
                document.getElementById('formAction').value = 'edit_vehicle';
                document.getElementById('vehicleId').value = vehicle.vehicle_id;
                document.getElementById('regNumber').value = vehicle.reg_number;
                document.getElementById('regNumber').disabled = true;
                document.getElementById('ownerName').value = vehicle.owner_name;
                document.getElementById('ownerPhone').value = vehicle.owner_phone;
                document.getElementById('ownerEmail').value = vehicle.owner_email || '';
                document.getElementById('vehicleType').value = vehicle.vehicle_type;
                document.getElementById('fastagId').value = vehicle.fastag_id || '';
                document.getElementById('isExempt').checked = vehicle.is_exempt == 1;
                document.getElementById('exemptReason').value = vehicle.exempt_reason || '';
                toggleExemptReason();
                document.getElementById('vehicleModal').classList.add('active');
            }
        })
        .catch(error => console.error('Error:', error));
}

function closeModal() {
    document.getElementById('vehicleModal').classList.remove('active');
}

function toggleExemptReason() {
    const group = document.getElementById('exemptReasonGroup');
    group.style.display = document.getElementById('isExempt').checked ? 'block' : 'none';
}

function submitVehicle(event) {
    event.preventDefault();

    const formData = new FormData(document.getElementById('vehicleForm'));

    fetch('vehicles.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeModal();
                loadVehicles();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
}

function deleteVehicle(vehicleId) {
    if (!confirm('Are you sure you want to delete this vehicle?')) return;

    const formData = new FormData();
    formData.append('action', 'delete_vehicle');
    formData.append('vehicle_id', vehicleId);
    formData.append('csrf_token', '<?php echo $csrf_token; ?>');

    fetch('vehicles.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                loadVehicles();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
}

// Load vehicles on page load
document.addEventListener('DOMContentLoaded', () => {
    loadVehicles();
});
</script>

</body>
</html>
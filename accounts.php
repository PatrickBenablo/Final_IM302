<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounts Management</title>
    <?php 
    require_once 'config.php'; 
    requireRole(['Admin', 'Teller', 'Customer']);
    $role = $_SESSION['role'];
    $is_admin_or_teller = in_array($role, ['Admin', 'Teller']);
    ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4"><i
                class="fas fa-building-columns me-3 text-success"></i><?php echo $is_admin_or_teller ? 'Accounts Management' : 'My Accounts'; ?>
        </h1>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>Operation successful!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($is_admin_or_teller): ?>
        <div class="d-flex justify-content-between mb-4">
            <h3>Account List</h3>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#accountModal">
                <i class="fas fa-plus me-2"></i>Add Account
            </button>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Account #</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <?php if ($is_admin_or_teller): ?> <th>Actions</th> <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($role === 'Customer') {
                        // Customer sees only their accounts
                        $stmt = $pdo->prepare("SELECT a.*, c.name as customer_name FROM accounts a JOIN customers c ON a.customer_id = c.id WHERE c.email = ? ORDER BY a.id DESC");
                        $stmt->execute([$_SESSION['username']]); // Demo: use email as user id
                    } else {
                        $stmt = $pdo->query("SELECT a.*, c.name as customer_name FROM accounts a JOIN customers c ON a.customer_id = c.id ORDER BY a.id DESC");
                    }
                    while ($row = $stmt->fetch()):
                    ?>
                    <tr class="<?php echo $row['status'] === 'inactive' ? 'table-danger' : ''; ?>">
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                        <td><strong><?php echo htmlspecialchars($row['account_number']); ?></strong></td>
                        <td class="text-success fw-bold">$<?php echo number_format($row['balance'], 2); ?></td>
                        <td>
                            <span class="badge <?php echo $row['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <?php if ($is_admin_or_teller): ?>
                        <td>
                            <button class="btn btn-sm btn-outline-success me-1"
                                onclick="editAccount(<?php echo $row['id']; ?>, <?php echo $row['customer_id']; ?>, '<?php echo htmlspecialchars(addslashes($row['account_number'])); ?>', <?php echo $row['balance']; ?>, '<?php echo $row['status']; ?>')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Delete this account? All transactions will be lost.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create/Edit Modal -->
    <?php if ($is_admin_or_teller): ?>
    <div class="modal fade" id="accountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="accountForm">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editAccountId">
                        <div class="mb-3">
                            <label class="form-label">Customer</label>
                            <select class="form-select" name="customer_id" required>
                                <option value="">Select Customer</option>
                                <?php
                                $cust_stmt = $pdo->query("SELECT id, name, email FROM customers ORDER BY name");
                                while ($cust = $cust_stmt->fetch()):
                                ?>
                                <option value="<?php echo $cust['id']; ?>">
                                    <?php echo htmlspecialchars($cust['name']) . ' (' . $cust['email'] . ')'; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Number</label>
                            <input type="text" class="form-control" name="account_number" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Initial Balance</label>
                            <input type="number" step="0.01" class="form-control" name="balance" value="0.00">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create" class="btn btn-success">Save Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // CRUD with PDO Prepared Statements
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin_or_teller) {
        $customer_id = (int)$_POST['customer_id'];
        $account_number = filter_var(trim($_POST['account_number']), FILTER_SANITIZE_STRING);
        $balance = (float)$_POST['balance'];
        $status = $_POST['status'];

        if (isset($_POST['create']) || isset($_POST['edit'])) {
            $id = (int)$_POST['id'];
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE accounts SET customer_id = ?, account_number = ?, balance = ?, status = ? WHERE id = ?");
                $stmt->execute([$customer_id, $account_number, $balance, $status, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO accounts (customer_id, account_number, balance, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$customer_id, $account_number, $balance, $status]);
            }
            header('Location: accounts.php?success=1');
            exit();
        }
    }

    if (isset($_GET['delete']) && $is_admin_or_teller) {
        $id = (int)$_GET['delete'];
        $stmt = $pdo->prepare("DELETE FROM accounts WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: accounts.php?success=1');
        exit();
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    <?php if ($is_admin_or_teller): ?>

    function editAccount(id, customer_id, account_number, balance, status) {
        document.getElementById('editAccountId').value = id;
        document.querySelector('[name="customer_id"]').value = customer_id;
        document.querySelector('[name="account_number"]').value = account_number;
        document.querySelector('[name="balance"]').value = balance;
        document.querySelector('[name="status"]').value = status;
        document.querySelector('.modal-title').textContent = 'Edit Account';
        const submitBtn = document.querySelector('[name="create"]');
        if (submitBtn) {
            submitBtn.textContent = 'Update Account';
            submitBtn.name = 'edit';
        }
        new bootstrap.Modal(document.getElementById('accountModal')).show();
    }

    document.getElementById('accountModal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('accountForm').reset();
        document.getElementById('editAccountId').value = '';
        document.querySelector('.modal-title').textContent = 'Add Account';
        const submitBtn = document.querySelector('[name="edit"]') || document.querySelector('[name="create"]');
        if (submitBtn) {
            submitBtn.textContent = 'Save Account';
            submitBtn.name = 'create';
        }
    });
    <?php endif; ?>
    </script>
</body>

</html>
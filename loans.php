<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management</title>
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
                class="fas fa-hand-holding-usd me-3 text-info"></i><?php echo $is_admin_or_teller ? 'Loans Management' : 'My Loans'; ?>
        </h1>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>Operation successful!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($is_admin_or_teller): ?>
        <div class="d-flex justify-content-between mb-4">
            <h3>Loans List</h3>
            <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#loanModal">
                <i class="fas fa-plus me-2"></i>Issue Loan
            </button>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Interest Rate</th>
                        <th>Status</th>
                        <?php if ($is_admin_or_teller): ?> <th>Actions</th> <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($role === 'Customer') {
                        $stmt = $pdo->prepare("SELECT l.*, c.name FROM loans l JOIN customers c ON l.customer_id = c.id WHERE c.email = ? ORDER BY l.id DESC");
                        $stmt->execute([$_SESSION['username']]);
                    } else {
                        $stmt = $pdo->query("SELECT l.*, c.name FROM loans l JOIN customers c ON l.customer_id = c.id ORDER BY l.id DESC");
                    }
                    while ($row = $stmt->fetch()):
                    ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td class="text-info fw-bold">$<?php echo number_format($row['amount'], 2); ?></td>
                        <td><?php echo $row['interest_rate']; ?>%</td>
                        <td>
                            <span class="badge <?php 
                                echo $row['status'] === 'approved' ? 'bg-success' : ($row['status'] === 'pending' ? 'bg-warning' : 'bg-secondary'); 
                            ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <?php if ($is_admin_or_teller): ?>
                        <td>
                            <button class="btn btn-sm btn-outline-info me-1"
                                onclick="editLoan(<?php echo $row['id']; ?>, <?php echo $row['customer_id']; ?>, <?php echo $row['amount']; ?>, <?php echo $row['interest_rate']; ?>, '<?php echo $row['status']; ?>')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Delete this loan?')">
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
    <div class="modal fade" id="loanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Issue New Loan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="loanForm">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editLoanId">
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
                            <label class="form-label">Loan Amount ($)</label>
                            <input type="number" step="0.01" min="100" class="form-control" name="amount" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Interest Rate (%)</label>
                            <input type="number" step="0.01" min="0" max="20" class="form-control" name="interest_rate"
                                required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="paid">Paid</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create" class="btn btn-info">Save Loan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // CRUD Operations
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin_or_teller) {
        $customer_id = (int)$_POST['customer_id'];
        $amount = (float)$_POST['amount'];
        $interest_rate = (float)$_POST['interest_rate'];
        $status = $_POST['status'];

        if (isset($_POST['create']) || isset($_POST['edit'])) {
            $id = (int)$_POST['id'];
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE loans SET customer_id = ?, amount = ?, interest_rate = ?, status = ? WHERE id = ?");
                $stmt->execute([$customer_id, $amount, $interest_rate, $status, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO loans (customer_id, amount, interest_rate, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$customer_id, $amount, $interest_rate, $status]);
            }
            header('Location: loans.php?success=1');
            exit();
        }
    }

    if (isset($_GET['delete']) && $is_admin_or_teller) {
        $id = (int)$_GET['delete'];
        $stmt = $pdo->prepare("DELETE FROM loans WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: loans.php?success=1');
        exit();
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    <?php if ($is_admin_or_teller): ?>

    function editLoan(id, customer_id, amount, interest_rate, status) {
        document.getElementById('editLoanId').value = id;
        document.querySelector('[name="customer_id"]').value = customer_id;
        document.querySelector('[name="amount"]').value = amount;
        document.querySelector('[name="interest_rate"]').value = interest_rate;
        document.querySelector('[name="status"]').value = status;
        document.querySelector('.modal-title').textContent = 'Edit Loan';
        const submitBtn = document.querySelector('[name="create"]');
        if (submitBtn) {
            submitBtn.textContent = 'Update Loan';
            submitBtn.name = 'edit';
        }
        new bootstrap.Modal(document.getElementById('loanModal')).show();
    }

    document.getElementById('loanModal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('loanForm').reset();
        document.getElementById('editLoanId').value = '';
        document.querySelector('.modal-title').textContent = 'Issue New Loan';
        const submitBtn = document.querySelector('[name="edit"]') || document.querySelector('[name="create"]');
        if (submitBtn) {
            submitBtn.textContent = 'Save Loan';
            submitBtn.name = 'create';
        }
    });
    <?php endif; ?>
    </script>
</body>

</html>
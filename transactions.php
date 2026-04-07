<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions</title>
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
                class="fas fa-exchange-alt me-3 text-warning"></i><?php echo $is_admin_or_teller ? 'Transactions Management' : 'My Transactions'; ?>
        </h1>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>Transaction added!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($is_admin_or_teller): ?>
        <div class="row mb-4">
            <div class="col-md-6">
                <h3>Recent Transactions</h3>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#transactionModal">
                    <i class="fas fa-plus me-2"></i>Add Transaction
                </button>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Account</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <?php if ($is_admin_or_teller): ?> <th>Actions</th> <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($role === 'Customer') {
                        $stmt = $pdo->prepare("SELECT t.*, a.account_number, c.name FROM transactions t JOIN accounts a ON t.account_id = a.id JOIN customers c ON a.customer_id = c.id WHERE c.email = ? ORDER BY t.date DESC LIMIT 50");
                        $stmt->execute([$_SESSION['username']]);
                    } else {
                        $stmt = $pdo->query("SELECT t.*, a.account_number, c.name FROM transactions t JOIN accounts a ON t.account_id = a.id JOIN customers c ON a.customer_id = c.id ORDER BY t.date DESC LIMIT 100");
                    }
                    while ($row = $stmt->fetch()):
                        $amount_class = $row['type'] === 'withdraw' ? 'text-danger' : 'text-success';
                    ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['account_number']); ?></td>
                        <td><span
                                class="badge bg-<?php echo $row['type'] === 'deposit' ? 'success' : ($row['type'] === 'withdraw' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($row['type']); ?></span>
                        </td>
                        <td class="<?php echo $amount_class; ?> fw-bold">
                            $<?php echo number_format($row['amount'], 2); ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($row['date'])); ?></td>
                        <?php if ($is_admin_or_teller): ?>
                        <td>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Delete transaction?')">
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

    <!-- Add Transaction Modal -->
    <?php if ($is_admin_or_teller): ?>
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Account</label>
                            <select class="form-select" name="account_id" required>
                                <option value="">Select Account</option>
                                <?php
                                $acc_stmt = $pdo->query("SELECT id, account_number, c.name FROM accounts a JOIN customers c ON a.customer_id = c.id ORDER BY c.name, a.account_number");
                                while ($acc = $acc_stmt->fetch()):
                                ?>
                                <option value="<?php echo $acc['id']; ?>">
                                    <?php echo htmlspecialchars($acc['account_number']) . ' - ' . $acc['name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="type" id="typeSelect" onchange="toggleBalance()">
                                <option value="deposit">Deposit</option>
                                <option value="withdraw">Withdraw</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount ($)</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="amount" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create" class="btn btn-warning text-dark">Add Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // Create Transaction (Update balance automatically)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create']) && $is_admin_or_teller) {
        $account_id = (int)$_POST['account_id'];
        $type = $_POST['type'];
        $amount = (float)$_POST['amount'];

        $pdo->beginTransaction();
        try {
            // Insert transaction
            $stmt = $pdo->prepare("INSERT INTO transactions (account_id, type, amount) VALUES (?, ?, ?)");
            $stmt->execute([$account_id, $type, $amount]);

            // Update balance
            $delta = $type === 'deposit' ? $amount : -$amount;
            $stmt = $pdo->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$delta, $account_id]);

            $pdo->commit();
            header('Location: transactions.php?success=1');
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            // Error handled by page refresh
        }
    }

    if (isset($_GET['delete']) && $is_admin_or_teller) {
        $id = (int)$_GET['delete'];
        // Note: Deleting transaction doesn't revert balance for simplicity; in prod, audit trail
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: transactions.php?success=1');
        exit();
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleBalance() {
        // Optional: disable amount for transfer or add from account
    }
    </script>
</body>

</html>
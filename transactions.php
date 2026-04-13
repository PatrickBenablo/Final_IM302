<?php
require_once 'config.php';
requireRole(['Admin', 'Teller', 'Customer']);
$role = $_SESSION['role'];
$is_admin_or_teller = in_array($role, ['Admin', 'Teller']);

// --- Transaction handlers (must run before any HTML output so header() works) ---
$error = null;
// Detect create either by explicit 'create' flag or by presence of required fields.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin_or_teller && (isset($_POST['create']) || isset($_POST['account_id']))) {
    $account_id = isset($_POST['account_id']) ? (int)$_POST['account_id'] : 0;
    $type = isset($_POST['type']) ? $_POST['type'] : '';
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;

    // Basic validation
    if ($account_id <= 0) {
        $error = 'Please select a valid account.';
    } elseif ($amount <= 0) {
        $error = 'Amount must be greater than zero.';
    } elseif (!in_array($type, ['deposit', 'withdraw', 'transfer'])) {
        $error = 'Invalid transaction type.';
    }

    if (!$error) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$account_id]);
            $acc = $stmt->fetch();
            if (!$acc) {
                throw new Exception('Account not found.');
            }

            $current_balance = (float)$acc['balance'];
            if ($type === 'withdraw' && $amount > $current_balance) {
                throw new Exception('Insufficient funds for withdrawal.');
            }

            // Insert transaction and update balance
            $stmt = $pdo->prepare("INSERT INTO transactions (account_id, type, amount) VALUES (?, ?, ?)");
            $stmt->execute([$account_id, $type, $amount]);
            $delta = $type === 'deposit' ? $amount : -$amount;
            $stmt = $pdo->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$delta, $account_id]);

            $pdo->commit();
            header('Location: transactions.php?success=1');
            exit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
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
// --- end handlers ---

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions</title>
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

        <?php if (isset($error) && $error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($is_admin_or_teller): ?>
        <div class="row mb-4">
            <div class="col-md-6">
                <h3>Recent Transactions</h3>
            </div>
            <div class="col-md-6 text-end" data-bs-toggle="modal" data-bs-target="#transactionModal" role="button" tabindex="0" style="cursor:pointer;">
                <button class="btn btn-warning">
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
                    <input type="hidden" name="create" value="1">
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

    

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleBalance() {
        // Optional: disable amount for transfer or add from account
    }
    // Ensure Add Transaction button always opens modal (fallback) and prevent double submits
    document.addEventListener('DOMContentLoaded', function() {
        var trigger = document.querySelector('[data-bs-target="#transactionModal"]');
        var modalEl = document.getElementById('transactionModal');
        if (trigger && modalEl) {
            var bsModal = new bootstrap.Modal(modalEl);
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                bsModal.show();
                // focus first input when shown
                setTimeout(function(){
                    var first = modalEl.querySelector('select[name="account_id"]') || modalEl.querySelector('input[name="amount"]');
                    if (first) first.focus();
                }, 200);
            });
            // keyboard accessibility: open modal on Enter or Space when the container is focused
            trigger.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    bsModal.show();
                }
            });
        }

        var form = document.querySelector('#transactionModal form');
        if (form) {
            form.addEventListener('submit', function(e){
                // Basic client-side validation
                var account = form.querySelector('[name="account_id"]').value;
                var amount = parseFloat(form.querySelector('[name="amount"]').value || 0);
                var type = form.querySelector('[name="type"]').value;
                if (!account || amount <= 0 || !['deposit','withdraw','transfer'].includes(type)) {
                    e.preventDefault();
                    alert('Please complete the form with valid values.');
                    return false;
                }
                // Prevent double submit
                var submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    // Delay disabling briefly so the submit button's name/value is included in the POST
                    setTimeout(function(){
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = 'Adding...';
                    }, 50);
                }
            });
        }
    });
    </script>
</body>

</html>
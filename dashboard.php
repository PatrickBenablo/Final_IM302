<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Banking System</title>
    <?php require_once 'config.php'; requireRole(['Admin', 'Teller', 'Customer']); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-university me-2"></i>Banking System
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-link disabled">
                    <i
                        class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username']) . ' (' . $_SESSION['role'] . ')'; ?>
                </span>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row mb-5">
            <div class="col">
                <h1 class="mb-4"><i class="fas fa-tachometer-alt me-3 text-primary"></i>
                    <?php echo $_SESSION['role']; ?> Dashboard
                </h1>
            </div>
        </div>

        <div class="row g-4">
            <?php if ($_SESSION['role'] === 'Admin'): ?>
            <div class="col-md-6 col-lg-3">
                <a href="customers.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-users fa-3x text-primary mb-3"></i>
                            <h3>Customers</h3>
                            <p class="text-muted">Manage Customers</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="accounts.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-building-columns fa-3x text-success mb-3"></i>
                            <h3>Accounts</h3>
                            <p class="text-muted">Manage Accounts</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="transactions.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-exchange-alt fa-3x text-warning mb-3"></i>
                            <h3>Transactions</h3>
                            <p class="text-muted">View Transactions</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="loans.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-hand-holding-usd fa-3x text-info mb-3"></i>
                            <h3>Loans</h3>
                            <p class="text-muted">Manage Loans</p>
                        </div>
                    </div>
                </a>
            </div>
            <?php elseif ($_SESSION['role'] === 'Teller'): ?>
            <div class="col-md-6 col-lg-4">
                <a href="accounts.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-building-columns fa-3x text-success mb-3"></i>
                            <h3>Accounts</h3>
                            <p class="text-muted">View & Update Accounts</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="transactions.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-exchange-alt fa-3x text-warning mb-3"></i>
                            <h3>Transactions</h3>
                            <p class="text-muted">Process Transactions</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="loans.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-hand-holding-usd fa-3x text-info mb-3"></i>
                            <h3>Loans</h3>
                            <p class="text-muted">View Loans</p>
                        </div>
                    </div>
                </a>
            </div>
            <?php else: // Customer ?>
            <div class="col-md-6 col-lg-6">
                <a href="accounts.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-building-columns fa-3x text-success mb-3"></i>
                            <h3>My Accounts</h3>
                            <p class="text-muted">View Account Details</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="transactions.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-exchange-alt fa-3x text-warning mb-3"></i>
                            <h3>Transactions</h3>
                            <p class="text-muted">My Transactions</p>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="loans.php" class="text-decoration-none">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-hand-holding-usd fa-3x text-info mb-3"></i>
                            <h3>My Loans</h3>
                            <p class="text-muted">Loan Status</p>
                        </div>
                    </div>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
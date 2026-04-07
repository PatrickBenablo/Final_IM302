<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banking System - Secure Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
</head>

<body>
    <div class="container d-flex align-items-center justify-content-center min-vh-100">
        <div class="row w-100 justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-university fa-4x text-primary mb-3"></i>
                            <h1 class="fw-bold">Banking System</h1>
                            <p class="text-muted">Secure Access Required</p>
                        </div>

                        <?php if (isset($_SESSION['role'])): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            Welcome, <?php echo htmlspecialchars($_SESSION['role']); ?>!
                            <a href="dashboard.php" class="btn btn-sm btn-primary ms-2">Go to Dashboard</a>
                        </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php 
                                if ($_GET['error'] === 'invalid') echo 'Invalid username or password.';
                                elseif ($_GET['error'] === 'access_denied') echo 'Access denied.';
                                else echo 'Login required.';
                                ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="login.php">
                            <div class="mb-3">
                                <label for="username" class="form-label"><i
                                        class="fas fa-user me-2"></i>Username</label>
                                <input type="text" class="form-control" id="username" name="username" required
                                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label"><i
                                        class="fas fa-lock me-2"></i>Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4">
                            <small class="text-muted">
                                Demo Accounts:<br>
                                <strong>admin</strong>/admin | <strong>teller</strong>/teller |
                                <strong>customer</strong>/customer
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
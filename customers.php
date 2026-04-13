<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers Management</title>
    <?php 
    require_once 'config.php'; 
    requireRole(['Admin']); // Only Admin full CRUD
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
        <h1 class="mb-4"><i class="fas fa-users me-3 text-primary"></i>Customers Management</h1>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>Operation successful!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Create Form (Modal Trigger) -->
        <div class="d-flex justify-content-between mb-4">
            <h3>Customer List</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal">
                <i class="fas fa-plus me-2"></i>Add Customer
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM customers ORDER BY id DESC");
                    while ($row = $stmt->fetch()):
                    ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['address']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1"
                                onclick="editCustomer(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars(addslashes($row['name'])); ?>', '<?php echo htmlspecialchars(addslashes($row['email'])); ?>', '<?php echo htmlspecialchars(addslashes($row['phone'])); ?>', '<?php echo htmlspecialchars(addslashes($row['address'])); ?>')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Delete this customer?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create/Edit Modal -->
    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="customerForm">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editId">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create" class="btn btn-primary">Save Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php
    // CRUD Operations with PDO Prepared Statements (SQL Injection Protected)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = filter_var(trim($_POST['name']), FILTER_SANITIZE_STRING);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $phone = filter_var($_POST['phone'], FILTER_SANITIZE_STRING);
        $address = filter_var($_POST['address'], FILTER_SANITIZE_STRING);

        if (isset($_POST['create']) || isset($_POST['edit'])) {
            $id = (int)$_POST['id'];
            if ($id > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $address, $id]);
            } else {
                // Create
                $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $address]);
            }
            header('Location: customers.php?success=1');
            exit();
        }
    }

    if (isset($_GET['delete'])) {
        $id = (int)$_GET['delete'];
        $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: customers.php?success=1');
        exit();
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function editCustomer(id, name, email, phone, address) {
        document.getElementById('editId').value = id;
        document.querySelector('[name="name"]').value = name;
        document.querySelector('[name="email"]').value = email;
        document.querySelector('[name="phone"]').value = phone;
        document.querySelector('[name="address"]').value = address;
        document.querySelector('.modal-title').textContent = 'Edit Customer';
        // mark the submit as edit to make server intent explicit
        const submitBtn = document.querySelector('[name="create"]');
        if (submitBtn) {
            submitBtn.textContent = 'Update Customer';
            submitBtn.name = 'edit';
        }
        new bootstrap.Modal(document.getElementById('customerModal')).show();
    }

    // Reset form for create
    document.getElementById('customerModal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('customerForm').reset();
        document.getElementById('editId').value = '';
        document.querySelector('.modal-title').textContent = 'Add Customer';
        const submitBtn = document.querySelector('[name="edit"]') || document.querySelector('[name="create"]');
        if (submitBtn) {
            submitBtn.textContent = 'Save Customer';
            submitBtn.name = 'create';
        }
    });
    </script>
</body>

</html>
<?php
session_start();

// صورة مثال لـ URL اللابتوب: https://m.media-amazon.com/images/I/81gyzwotymL._AC_SL1500_.jpg

// هون منعرّف المنتجات الأساسية اللي عنا ومنجهز كل شي
// Part 1: Data Structure & Initialization
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        ['id' => 1, 'name' => 'Laptop', 'description' => '8 GB', 'price' => 200.00, 'category' => 'Electronics', 'image_url' => 'https://via.placeholder.com/50'],
    ];
}
$products = &$_SESSION['products']; // Use a reference to modify session directly

$errors = [];
$submittedData = [];
$successMessage = '';

// Retrieve success message from session and then clear it
if (isset($_SESSION['success_message'])) {
    $successMessage = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

$editingProduct = null;
$formButtonText = 'Add Product';
$editProductId = $_GET['edit_id'] ?? null;

if ($editProductId !== null) {
    foreach ($products as $product) {
        if ($product['id'] == $editProductId) {
            $editingProduct = $product;
            $submittedData = $product; // Pre-populate form with product data
            $formButtonText = 'Update Product';
            break;
        }
    }
}

// هون منستقبل البيانات اللي جاية من الفورم ومنتأكد منها
// Part 2: Form Handling & Validation Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedData = $_POST;

    // Handle product deletion
    if (isset($_POST['delete_id'])) {
        $deleteId = (int)$_POST['delete_id'];
        error_log("Attempting to delete product with ID: " . $deleteId);
        $found = false;
        foreach ($products as $key => $product) {
            if ($product['id'] === $deleteId) {
                error_log("Found product with ID " . $deleteId . " at key " . $key);
                unset($products[$key]);
                $found = true;
                $_SESSION['success_message'] = "Product (ID: {$deleteId}) was deleted successfully!";
                break;
            }
        }
        if (!$found) {
            error_log("Product with ID " . $deleteId . " not found for deletion.");
        }
        // Re-index the array to prevent issues with foreach loops later
        $products = array_values($products);
        error_log("Products array after deletion and re-indexing: " . print_r($products, true));
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // ... existing form submission logic for add/update
    // Sanitize and Validate Inputs
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');

    if (empty($name)) {
        $errors['name'] = 'Product name is required.';
    }

    if (empty($description)) {
        $errors['description'] = 'Description is required.';
    } elseif (is_numeric($description)) { // Check if it's purely numeric
        $errors['description'] = 'Description cannot be only numbers.';
    }

    if (empty($price)) {
        $errors['price'] = 'Price is required.';
    } elseif (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Price must be a positive number.';
    }

    if (empty($category)) {
        $errors['category'] = 'Category is required.';
    }

    if (!empty($image_url) && !filter_var($image_url, FILTER_VALIDATE_URL)) {
        $errors['image_url'] = 'Please enter a valid URL for the image.';
    }

    // Process Valid Data
    // اذا كل شي تمام، منضيف المنتج الجديد أو منحدّث الموجود
    if (empty($errors)) {
        $productIdToProcess = $_POST['product_id'] ?? null; // Hidden field for product ID in edit mode

        if ($productIdToProcess !== null && $productIdToProcess == $editProductId) { // Update existing product
            foreach ($products as $key => $product) {
                if ($product['id'] == $productIdToProcess) {
                    $products[$key] = [
                        'id' => (int)$productIdToProcess,
                        'name' => htmlspecialchars($name),
                        'description' => htmlspecialchars($description),
                        'price' => (float)$price,
                        'category' => htmlspecialchars($category),
                        'image_url' => htmlspecialchars($image_url)
                    ];
                    $_SESSION['success_message'] = "Product '<strong>" . htmlspecialchars($name) . "</strong>' was updated successfully!";
                    break;
                }
            }
        } else { // Add new product
            // Generate a new unique id
            $newId = count($products) > 0 ? max(array_column($products, 'id')) + 1 : 1;

            // Add the new product to the $products array
            $products[] = [
                'id' => $newId,
                'name' => htmlspecialchars($name),
                'description' => htmlspecialchars($description),
                'price' => (float)$price,
                'category' => htmlspecialchars($category),
                'image_url' => htmlspecialchars($image_url)
            ];
            $_SESSION['success_message'] = "Product '<strong>" . htmlspecialchars($name) . "</strong>' was added successfully!";
        }
        
        // Clear submitted data for a clean form
        $submittedData = [];

        // Redirect to the same page to prevent form resubmission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

$categories = ['Electronics', 'Books', 'Clothing'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Inventory Management</title>
    <!-- Part 0: Project Setup & Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">Product Inventory</h1>

        <!-- هون منطبع رسايل للمستخدم اذا نجحت العملية أو صار في أخطاء -->
        <!-- Part 3: HTML Integration - Display Messages -->
        <?php if ($successMessage): ?>
            <div class="alert alert-success" style="background-color: #0F5132; color: white;">
                <?php echo $successMessage; ?> <!-- لون لنجاح الاضافة -->
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" style="background-color: #8B0000; color: white;">
                <p class="mb-0">Please fix the following errors:</p> <!-- لون عند فشل اضاة المنتج -->
            </div>
        <?php endif; ?>

        <!-- هاد الجدول اللي بيعرض كل المنتجات -->
        <!-- Part 1 & 3: Display Product Table -->
        <div class="card mb-5">
            <div class="card-header">
                <h2 class="text-primary">Product List</h2>
            </div>
            <div class="card-body">
                <table class="table table-striped table-hover table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">ID</th>
                            <th class="text-center">Image</th>
                            <th class="text-center">Name</th>
                            <th class="text-center">Description</th>
                            <th class="text-center">Price</th>
                            <th class="text-center">Category</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td class="text-center"><?php echo $product['id']; ?></td>
                                <td class="text-center">
                                    <?php if (!empty($product['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?php echo htmlspecialchars($product['name']); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($product['description']); ?></td>
                                <td class="text-center">$<?php echo number_format($product['price'], 2); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($product['category']); ?></td>
                                <td class="text-center">
                                    <a href="?edit_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning me-2">Edit</a>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteConfirmModal" data-product-id="<?php echo $product['id']; ?>" data-product-name="<?php echo htmlspecialchars($product['name']); ?>">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- وهي الفورم اللي من خلالها منضيف منتج جديد -->
        <!-- Part 2 & 3: Add Product Form -->
        <div class="card">
            <div class="card-header">
                <h2>Add New Product</h2>
            </div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . ($editingProduct ? '?edit_id=' . $editingProduct['id'] : '')); ?>" method="POST" novalidate>
                    <?php if ($editingProduct): ?>
                        <input type="hidden" name="product_id" value="<?php echo $editingProduct['id']; ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label for="name" class="form-label <?php echo $editingProduct ? 'text-warning' : ''; ?>">Product Name</label>
                        <input type="text" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>" id="name" name="name" value="<?php echo htmlspecialchars($submittedData['name'] ?? ''); ?>">
                        <?php if (isset($errors['name'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['name']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label <?php echo $editingProduct ? 'text-warning' : ''; ?>">Description</label>
                        <textarea class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>" id="description" name="description" rows="3"><?php echo htmlspecialchars($submittedData['description'] ?? ''); ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['description']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="price" class="form-label <?php echo $editingProduct ? 'text-warning' : ''; ?>">Price</label>
                        <input type="number" step="0.01" class="form-control <?php echo isset($errors['price']) ? 'is-invalid' : ''; ?>" id="price" name="price" value="<?php echo htmlspecialchars($submittedData['price'] ?? ''); ?>">
                        <?php if (isset($errors['price'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['price']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="category" class="form-label <?php echo $editingProduct ? 'text-warning' : ''; ?>">Category</label>
                        <select class="form-select <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>" id="category" name="category">
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo (isset($submittedData['category']) && $submittedData['category'] === $cat) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['category']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="image_url" class="form-label <?php echo $editingProduct ? 'text-warning' : ''; ?>">Image URL</label>
                        <input type="url" class="form-control <?php echo isset($errors['image_url']) ? 'is-invalid' : ''; ?>" id="image_url" name="image_url" value="<?php echo htmlspecialchars($submittedData['image_url'] ?? ''); ?>">
                        <?php if (isset($errors['image_url'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['image_url']; ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn <?php echo $editingProduct ? 'btn-warning' : 'btn-primary'; ?>"><?php echo $formButtonText; ?></button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteConfirmModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete product "<span id="modalProductName"></span>" (ID: <span id="modalProductId"></span>)?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" style="display: inline;">
                        <input type="hidden" name="delete_id" id="deleteProductIdInput">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var deleteConfirmModal = document.getElementById('deleteConfirmModal');
            if (deleteConfirmModal) { // Check if modal element exists
                deleteConfirmModal.addEventListener('show.bs.modal', function (event) {
                    var button = event.relatedTarget; // Button that triggered the modal
                    var productId = button.getAttribute('data-product-id');
                    var productName = button.getAttribute('data-product-name');

                    console.log('Modal triggered for Product ID:', productId, 'Name:', productName); // Debugging line

                    var modalProductId = deleteConfirmModal.querySelector('#modalProductId');
                    var modalProductName = deleteConfirmModal.querySelector('#modalProductName');
                    var deleteProductIdInput = deleteConfirmModal.querySelector('#deleteProductIdInput');

                    if (modalProductId) modalProductId.textContent = productId;
                    if (modalProductName) modalProductName.textContent = productName;
                    if (deleteProductIdInput) deleteProductIdInput.value = productId;
                });
            }
        });
    </script>
</body>
</html>

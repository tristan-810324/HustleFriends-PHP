<?php
session_start();
require_once('../config/db.php');

// Itakda ang response type bilang JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Tukuyin kung anong action ang gagawin (default ay 'add' para sa details link)
    $action = isset($_POST['action']) ? $_POST['action'] : 'add';

    // =========================================================================
    // CODE MODULE: ADD TO CART (Mula sa product_details.php)
    // =========================================================================
    if ($action === 'add') {
        $product_id = isset($_POST['product_id']) ? mysqli_real_escape_string($conn, $_POST['product_id']) : null;
        $size = isset($_POST['size']) ? mysqli_real_escape_string($conn, $_POST['size']) : 'N/A';

        if (!$product_id) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid product ID.']);
            exit;
        }

        // I-check sa database kung existing ang product para makuha ang stock metrics
        $query = "SELECT name, price, image_path, stock, sizes FROM products WHERE id = '$product_id' LIMIT 1";
        $result = mysqli_query($conn, $query);
        $product = mysqli_fetch_assoc($result);

        if (!$product) {
            echo json_encode(['status' => 'error', 'message' => 'Product not found in database.']);
            exit;
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $cart_item_key = $product_id . "_" . $size;
        $current_cart_qty = isset($_SESSION['cart'][$cart_item_key]) ? $_SESSION['cart'][$cart_item_key]['quantity'] : 0;
        $requested_qty = $current_cart_qty + 1;

        // REAL-TIME WAREHOUSE GUARD-RAIL CHECK
        $db_global_stock = intval($product['stock']);
        $db_sizes_string = trim($product['sizes']);

        if ($db_global_stock < $requested_qty) {
            echo json_encode([
                'status' => 'error',
                'message' => '⚠️ Sorry! The stock for ' . $product['name'] . ' is insufficient. Only ' . $db_global_stock . ' unit(s) remain in our warehouse.'
            ]);
            exit;
        }

        if (!empty($db_sizes_string) && $size !== 'N/A') {
            $size_list = preg_split('/,\s*/', $db_sizes_string);
            $size_found = false;
            $available_size_qty = 0;

            foreach ($size_list as $size_data) {
                if (strpos($size_data, ':') !== false) {
                    $parts = explode(':', $size_data);
                    $current_size_name = trim($parts[0]);
                    $current_size_qty = (int)trim($parts[1]);

                    if (strcasecmp($current_size_name, $size) === 0) {
                        $size_found = true;
                        $available_size_qty = $current_size_qty;
                        break;
                    }
                }
            }

            if ($size_found && $available_size_qty < $requested_qty) {
                echo json_encode([
                    'status' => 'error',
                    'message' => '⚠️ Sorry! The selected variant (Size ' . $size . ') for ' . $product['name'] . ' has only ' . $available_size_qty . ' unit(s) left in our warehouse.'
                ]);
                exit;
            }
        }

        // Commit execution to session storage array
        if (isset($_SESSION['cart'][$cart_item_key])) {
            $_SESSION['cart'][$cart_item_key]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$cart_item_key] = [
                'id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image_path'],
                'size' => $size,
                'quantity' => 1
            ];
        }

        $total_items = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total_items += $item['quantity'];
        }

        echo json_encode([
            'status' => 'success', 
            'message' => 'Item added to cart',
            'cart_count' => $total_items
        ]);
        exit;
    }

    // =========================================================================
    // CODE MODULE: UPDATE QUANTITY (Mula sa + at - buttons ng cart.php)
    // =========================================================================
    elseif ($action === 'update') {
        $key = $_POST['key'] ?? '';
        $delta = (int)($_POST['delta'] ?? 0);

        if (isset($_SESSION['cart'][$key])) {
            $product_id = $_SESSION['cart'][$key]['id'];
            $size = $_SESSION['cart'][$key]['size'];
            $current_qty = $_SESSION['cart'][$key]['quantity'];
            $requested_qty = $current_qty + $delta;

            // Huwag hayaang bumaba sa 1 ang quantity
            if ($requested_qty < 1) {
                echo json_encode(['status' => 'success', 'success' => true]);
                exit;
            }

            // Magsagawa lang ng database checks kung magdadagdag ng panibagong piraso (+1 delta control)
            if ($delta > 0) {
                $query = "SELECT name, stock, sizes FROM products WHERE id = '$product_id' LIMIT 1";
                $result = mysqli_query($conn, $query);
                $product = mysqli_fetch_assoc($result);

                if ($product) {
                    $db_global_stock = intval($product['stock']);
                    $db_sizes_string = trim($product['sizes']);

                    // 1. Global Stock Validation Check
                    if ($db_global_stock < $requested_qty) {
                        echo json_encode([
                            'status' => 'error',
                            'message' => '⚠️ Warehouse Limit: Cannot add more. Only ' . $db_global_stock . ' unit(s) of ' . $product['name'] . ' remain.'
                        ]);
                        exit;
                    }

                    // 2. Size Variant Matrix Verification Check
                    if (!empty($db_sizes_string) && $size !== 'N/A') {
                        $size_list = preg_split('/,\s*/', $db_sizes_string);
                        $size_found = false;
                        $available_size_qty = 0;

                        foreach ($size_list as $size_data) {
                            if (strpos($size_data, ':') !== false) {
                                $parts = explode(':', $size_data);
                                $current_size_name = trim($parts[0]);
                                $current_size_qty = (int)trim($parts[1]);

                                if (strcasecmp($current_size_name, $size) === 0) {
                                    $size_found = true;
                                    $available_size_qty = $current_size_qty;
                                    break;
                                }
                            }
                        }

                        if ($size_found && $available_size_qty < $requested_qty) {
                            echo json_encode([
                                'status' => 'error',
                                'message' => '⚠️ Size Limit: The variant (Size ' . $size . ') only has ' . $available_size_qty . ' unit(s) left in stock.'
                            ]);
                            exit;
                        }
                    }
                }
            }

         
            $_SESSION['cart'][$key]['quantity'] = $requested_qty;
            echo json_encode(['status' => 'success', 'success' => true]);
            exit;
        }
    }

    elseif ($action === 'remove') {
        $key = $_POST['key'] ?? '';
        if (isset($_SESSION['cart'][$key])) {
            unset($_SESSION['cart'][$key]);
            echo json_encode(['status' => 'success', 'success' => true]);
            exit;
        }
    }
}

echo json_encode(['status' => 'error', 'message' => 'Invalid server core route call.']);
exit;
?>
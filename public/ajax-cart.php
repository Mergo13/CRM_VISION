<?php
session_start();
header('Content-Type: application/json');

$action = isset($_GET['action']) ? $_GET['action'] : '';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        $item = [
            'id' => uniqid('', true),
            'product_type' => isset($_POST['product_type']) ? $_POST['product_type'] : 'unbekannt',
            'model' => isset($_POST['model']) ? $_POST['model'] : 'standard',
            'quantity' => isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1,
            'price' => isset($_POST['price']) ? (float)$_POST['price'] : 0.0,
            'design_file' => isset($_POST['design_file']) ? $_POST['design_file'] : null,
            'options' => [
                'size' => isset($_POST['size']) ? $_POST['size'] : null,
                'color' => isset($_POST['color']) ? $_POST['color'] : null,
                'custom_text' => isset($_POST['custom_text']) ? $_POST['custom_text'] : null
            ]
        ];
        $_SESSION['cart'][] = $item;
        echo json_encode(['success' => true, 'cart_count' => count($_SESSION['cart'])]);
        break;

    case 'remove':
        $id = $_GET['id'];
        foreach ($_SESSION['cart'] as $key => $item) {
            if ($item['id'] === $id) {
                unset($_SESSION['cart'][$key]);
                $_SESSION['cart'] = array_values($_SESSION['cart']);
                break;
            }
        }
        echo json_encode(['success' => true, 'cart_count' => count($_SESSION['cart'])]);
        break;

    case 'update':
        $id = $_POST['id'];
        $qty = (int)$_POST['quantity'];
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] === $id) {
                $item['quantity'] = $qty;
                break;
            }
        }
        echo json_encode(['success' => true]);
        break;

    case 'count':
        echo json_encode(['count' => count($_SESSION['cart'])]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}

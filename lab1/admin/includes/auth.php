<?php
session_start();

// Kiểm tra đăng nhập admin
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Yêu cầu đăng nhập
function requireLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: ../login.php");
        exit;
    }
}

// Lấy thông tin admin hiện tại
function getCurrentAdmin($conn) {
    if (isAdminLoggedIn()) {
        $stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}

// Chỉ chạy code này nếu $conn đã được khởi tạo
if (isset($conn) && isset($_SESSION['admin_id']) && !isset($_SESSION['employee_id'])) {
    // Check if admin exists in employees table
    $stmt = $conn->prepare("SELECT id FROM employees WHERE email = (SELECT email FROM admin_users WHERE id = ?)");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row) {
            $_SESSION['employee_id'] = $row['id'];
        } else {
            // Get admin info and manager role
            $stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['admin_id']);
            $stmt->execute();
            $admin_result = $stmt->get_result();
            $admin = $admin_result->fetch_assoc();
            
            $stmt = $conn->prepare("SELECT id FROM roles WHERE name = 'Manager'");
            $stmt->execute();
            $role_result = $stmt->get_result();
            $role = $role_result->fetch_assoc();
            
            if ($role && $admin) {
                // Create employee record for admin
                $stmt = $conn->prepare("
                    INSERT INTO employees (role_id, full_name, email, password, status) 
                    VALUES (?, ?, ?, ?, 'active')
                ");
                $stmt->bind_param("isss", $role['id'], $admin['fullname'], $admin['email'], $admin['password']);
                $stmt->execute();
                $_SESSION['employee_id'] = $conn->insert_id;
            }
        }
        $stmt->close();
    }
}
?>
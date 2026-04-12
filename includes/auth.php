<?php
// Authentication Helper Functions

require_once __DIR__ . '/db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isUser() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'patient';
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

function requireUser() {
    requireLogin();
    if (!isUser()) {
        header('Location: ' . SITE_URL . '/admin/dashboard.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/user/dashboard.php');
        exit();
    }
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserType() {
    return $_SESSION['user_type'] ?? null;
}

function getCurrentPatientId() {
    if (!isLoggedIn() || !isUser()) {
        return null;
    }
    
    $db = Database::getInstance();
    $result = $db->fetchOne(
        "SELECT id FROM patients WHERE user_id = ?",
        [getCurrentUserId()]
    );
    
    return $result ? $result['id'] : null;
}

function login($email, $password, $userType = null) {
    $db = Database::getInstance();
    
    $sql = "SELECT * FROM users WHERE email = ?";
    $params = [$email];
    
    if ($userType) {
        $sql .= " AND user_type = ?";
        $params[] = $userType;
    }
    
    $user = $db->fetchOne($sql, $params);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['user_type'] = $user['user_type'];
        
        return true;
    }
    
    return false;
}

function logout() {
    session_unset();
    session_destroy();
    header('Location: ' . SITE_URL . '/login.php');
    exit();
}

function register($email, $password, $firstName, $lastName, $dob, $gender, $phone, $address = '', $emergencyContact = '', $emergencyPhone = '') {
    $db = Database::getInstance();
    
    // Check if email already exists
    $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing) {
        return ['success' => false, 'message' => 'Email already registered'];
    }
    
    // Start transaction
    $db->getConnection()->beginTransaction();
    
    try {
        // Insert user
        $userId = $db->insert('users', [
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'user_type' => 'patient'
        ]);
        
        // Insert patient
        $patientId = $db->insert('patients', [
            'user_id' => $userId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $dob,
            'gender' => $gender,
            'phone' => $phone,
            'address' => $address,
            'emergency_contact_name' => $emergencyContact,
            'emergency_contact_phone' => $emergencyPhone
        ]);
        
        $db->getConnection()->commit();
        
        // Auto login after registration
        $_SESSION['user_id'] = $userId;
        $_SESSION['email'] = $email;
        $_SESSION['user_type'] = 'patient';
        
        return ['success' => true, 'message' => 'Registration successful'];
        
    } catch (Exception $e) {
        $db->getConnection()->rollBack();
        return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
    }
}

function changePassword($userId, $currentPassword, $newPassword) {
    $db = Database::getInstance();
    
    // Verify current password
    $user = $db->fetchOne("SELECT password FROM users WHERE id = ?", [$userId]);
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Update password
    $result = $db->update('users', 
        ['password' => password_hash($newPassword, PASSWORD_DEFAULT)],
        'id = ?',
        [$userId]
    );
    
    if ($result !== false) {
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to change password'];
}
?>

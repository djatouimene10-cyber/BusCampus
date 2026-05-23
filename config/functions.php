<?php
// config/functions.php

// ============================================
// دالة إضافة سجل النشاط (Log)
// ============================================
function addLog($conn, $user_id, $action, $details = null) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // إذا كان user_id غير موجود (null) نستخدم NULL في قاعدة البيانات
    if($user_id === null) {
        $sql = "INSERT INTO logs_activite (user_id, action, details, ip_address) VALUES (NULL, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        return $stmt->execute([$action, $details, $ip_address]);
    } else {
        $sql = "INSERT INTO logs_activite (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        return $stmt->execute([$user_id, $action, $details, $ip_address]);
    }
}

// ============================================
// دالة إرسال إشعار (Notification)
// ============================================
function sendNotification($conn, $user_id, $titre, $message, $type = 'info') {
    $sql = "INSERT INTO notifications (user_id, titre, message, type) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$user_id, $titre, $message, $type]);
}

// ============================================
// دالة جلب إحصائيات المستخدم
// ============================================
function getUserStats($conn, $user_id) {
    $stats = [];
    
    // عدد الطلبات
    $sql = "SELECT COUNT(*) as total FROM demandes WHERE etudiant_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $stats['demandes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // عدد الإشعارات غير المقروءة
    $sql = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND est_lu = 0";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $stats['notifications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    return $stats;
}
?>
<?php
require_once 'config.php';
session_start();

// التحقق من تسجيل دخول الأدمن
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$department_id = $_SESSION['department_id'];

// معالجة الموافقة على الغياب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_absence'])) {
    $absence_id = $_POST['absence_id'];
    $teacher_message = $_POST['teacher_message'] ?? '';
    
    // تحديث حالة الغياب إلى موافق عليه
    $stmt = $conn->prepare("UPDATE absences SET status = 'approved' WHERE id = ?");
    $stmt->bind_param("i", $absence_id);
    $stmt->execute();
    
    // جلب معلومات الغياب لإرسال الإشعارات
    $stmt = $conn->prepare("
        SELECT a.*, a.date_debut, a.date_fin, s.first_name, s.last_name, sub.name as subject_name, 
               d.name as department_name, l.name as level_name
        FROM absences a
        JOIN students s ON a.student_id = s.id
        JOIN subjects sub ON a.subject_id = sub.id
        JOIN levels l ON s.level_id = l.id
        JOIN users u ON s.user_id = u.id
        JOIN departments d ON u.department_id = d.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $absence_id);
    $stmt->execute();
    $absence = $stmt->get_result()->fetch_assoc();
    
    // إرسال إشعار للطالب
    $date_text = isset($absence['date_debut']) && isset($absence['date_fin']) 
        ? "du " . date('d/m/Y', strtotime($absence['date_debut'])) . " au " . date('d/m/Y', strtotime($absence['date_fin']))
        : "du " . date('d/m/Y', strtotime($absence['date']));
    
    $student_notification = "Votre absence " . $date_text . " en " . $absence['subject_name'] . " a été approuvée.";
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $absence['student_id'], $student_notification);
    $stmt->execute();
    
    // إرسال إشعارات للمعلمين في نفس القسم والمادة
    $teacher_notification = "Absence approuvée: " . $absence['first_name'] . ' ' . $absence['last_name'] . 
                           " - " . $absence['subject_name'] . " - " . $date_text;
    if ($teacher_message) {
        $teacher_notification .= "\nMessage: " . $teacher_message;
    }
    
    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, message)
        SELECT DISTINCT u.id, ?
        FROM users u
        JOIN teachers t ON u.id = t.user_id
        JOIN teacher_subject_levels tsl ON t.id = tsl.teacher_id
        WHERE u.role = 'teacher' 
        AND u.department_id = ?
        AND tsl.subject_id = ?
        AND tsl.level_id = ?
    ");
    $stmt->bind_param("siii", $teacher_notification, $department_id, $absence['subject_id'], $absence['level_id']);
    $stmt->execute();
    
    $_SESSION['success'] = "Absence approuvée avec succès!";
    header("Location: admin_dashboard.php");
    exit();
}

// معالجة رفض الغياب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_absence'])) {
    $absence_id = $_POST['absence_id'];
    $rejection_reason = $_POST['rejection_reason'] ?? '';
    
    // تحديث حالة الغياب إلى مرفوض مع سبب الرفض
    $stmt = $conn->prepare("UPDATE absences SET status = 'rejected', reason = ? WHERE id = ?");
    $stmt->bind_param("si", $rejection_reason, $absence_id);
    $stmt->execute();
    
    // جلب معلومات الغياب لإرسال الإشعار للطالب
    $stmt = $conn->prepare("
        SELECT a.*, a.date_debut, a.date_fin, s.first_name, s.last_name, sub.name as subject_name, u.id as student_user_id
        FROM absences a
        JOIN students s ON a.student_id = s.id
        JOIN subjects sub ON a.subject_id = sub.id
        JOIN users u ON s.user_id = u.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $absence_id);
    $stmt->execute();
    $absence = $stmt->get_result()->fetch_assoc();
    
    // إرسال إشعار للطالب
    $date_text = isset($absence['date_debut']) && isset($absence['date_fin']) 
        ? "du " . date('d/m/Y', strtotime($absence['date_debut'])) . " au " . date('d/m/Y', strtotime($absence['date_fin']))
        : "du " . date('d/m/Y', strtotime($absence['date']));
    
    $student_notification = "Votre absence " . $date_text . " en " . $absence['subject_name'] . " a été rejetée.";
    if ($rejection_reason) {
        $student_notification .= " Raison: " . $rejection_reason;
    }
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $absence['student_user_id'], $student_notification);
    $stmt->execute();
    
    $_SESSION['success'] = "Absence rejetée avec succès!";
    header("Location: admin_dashboard.php");
    exit();
}

// جلب إحصائيات القسم
$stmt = $conn->prepare("
    SELECT 
        COUNT(DISTINCT s.id) as total_students,
        COUNT(DISTINCT t.id) as total_teachers,
        COUNT(a.id) as total_absences,
        SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending_absences,
        SUM(CASE WHEN a.status = 'approved' THEN 1 ELSE 0 END) as approved_absences,
        SUM(CASE WHEN a.status = 'rejected' THEN 1 ELSE 0 END) as rejected_absences
    FROM users u
    LEFT JOIN students s ON u.id = s.user_id
    LEFT JOIN teachers t ON u.id = t.user_id
    LEFT JOIN absences a ON s.id = a.student_id
    WHERE u.department_id = ? AND u.role IN ('student', 'teacher')
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// جلب الغيابات في انتظار الموافقة
$stmt = $conn->prepare("
    SELECT a.*, a.date_debut, a.date_fin, a.justification_document, a.reason as justification_reason,
           s.first_name, s.last_name, sub.name as subject_name, 
           l.name as level_name, sd.name as sub_department_name
    FROM absences a
    JOIN students s ON a.student_id = s.id
    JOIN subjects sub ON a.subject_id = sub.id
    JOIN levels l ON s.level_id = l.id
    JOIN users u ON s.user_id = u.id
    JOIN sub_departments sd ON u.sub_department_id = sd.id
    WHERE a.status = 'pending' AND u.department_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$pending_absences = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// جلب أحدث الغيابات التي تمت معالجتها
$stmt = $conn->prepare("
    SELECT a.*, a.date_debut, a.date_fin, s.first_name, s.last_name, sub.name as subject_name, 
           l.name as level_name, sd.name as sub_department_name
    FROM absences a
    JOIN students s ON a.student_id = s.id
    JOIN subjects sub ON a.subject_id = sub.id
    JOIN levels l ON s.level_id = l.id
    JOIN users u ON s.user_id = u.id
    JOIN sub_departments sd ON u.sub_department_id = sd.id
    WHERE a.status IN ('approved', 'rejected') AND u.department_id = ?
    ORDER BY a.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$recent_absences = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// جلب معلومات القسم
$stmt = $conn->prepare("SELECT name, description FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$department = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Administrateur - Justifly</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== متغيرات الألوان ===== */
        :root {
            /* Dark Mode (الافتراضي) */
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: rgba(255, 255, 255, 0.05);
            --bg-card-hover: rgba(255, 255, 255, 0.1);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border-color: rgba(255, 255, 255, 0.1);
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            --nav-bg: rgba(15, 23, 42, 0.8);
            --nav-border: rgba(31, 41, 55, 0.8);
            --select-bg: #1f2937;
            --select-border: #374151;
            --accent-color: #667eea;
            --accent-hover: #7c3aed;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --shape-bg: rgba(102, 126, 234, 0.2);
            --shape-bg-2: rgba(118, 75, 162, 0.2);
            --shape-bg-3: rgba(240, 147, 251, 0.2);
            --shape-bg-4: rgba(16, 185, 129, 0.2);
            --shadow-color: rgba(0, 0, 0, 0.2);
            --table-hover: rgba(255, 255, 255, 0.05);
            --input-bg: rgba(255, 255, 255, 0.05);
        }

        /* Light Mode - محسّن */
        [data-theme="light"] {
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-card: rgba(255, 255, 255, 0.9);
            --bg-card-hover: rgba(241, 245, 249, 0.9);
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border-color: rgba(226, 232, 240, 0.8);
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            --nav-bg: rgba(255, 255, 255, 0.9);
            --nav-border: rgba(241, 245, 249, 0.9);
            --select-bg: #f1f5f9;
            --select-border: #e2e8f0;
            --accent-color: #667eea;
            --accent-hover: #7c3aed;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --shape-bg: rgba(102, 126, 234, 0.1);
            --shape-bg-2: rgba(118, 75, 162, 0.1);
            --shape-bg-3: rgba(240, 147, 251, 0.1);
            --shape-bg-4: rgba(16, 185, 129, 0.1);
            --shadow-color: rgba(0, 0, 0, 0.1);
            --table-hover: rgba(102, 126, 234, 0.05);
            --input-bg: rgba(241, 245, 249, 0.8);
        }

        /* ===== أنماط عامة ===== */
        body { 
            font-family: 'Inter', sans-serif; 
            overflow-x: hidden;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        
        .gradient-bg { 
            background: var(--gradient-primary); 
        }
        
        .sidebar {
            background: var(--bg-secondary);
            border-right: 1px solid var(--border-color);
            min-height: 100vh;
            position: fixed;
            width: 250px;
            z-index: 100;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px var(--shadow-color);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            width: calc(100% - 250px);
            transition: all 0.3s ease;
        }
        
        .stat-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px var(--shadow-color);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 1rem;
        }
        
        .table-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 32px var(--shadow-color);
            transition: all 0.3s ease;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
        }
        
        .status-pending {
            background: rgba(251, 191, 36, 0.2);
            color: var(--warning-color);
        }
        
        .status-approved {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success-color);
        }
        
        .status-rejected {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger-color);
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--success-color);
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-success:hover {
            background: rgba(16, 185, 129, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--danger-color);
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-danger:hover {
            background: rgba(239, 68, 68, 0.3);
            transform: translateY(-2px);
        }
        
        .sidebar-item {
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .sidebar-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: var(--accent-color);
        }
        
        .sidebar-item.active {
            background: var(--gradient-primary);
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background-color: var(--bg-secondary);
            margin: 10% auto;
            padding: 2rem;
            border-radius: 16px;
            width: 80%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border-color);
        }
        
        .close {
            color: var(--text-secondary);
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .close:hover {
            color: var(--text-primary);
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--accent-color);
            background: var(--bg-card-hover);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--success-color);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        /* ===== السويتش (Toggle Switch) ===== */
        .theme-switch-nav {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            padding: 3px;
            box-shadow: 0 4px 15px var(--shadow-color);
            margin: 1rem 0;
            width: 100%;
            justify-content: center;
        }

        .theme-label {
            margin: 0 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--accent-color);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        /* تحسين الجداول */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
        }
        
        th {
            font-weight: 600;
            color: var(--text-primary);
            border-bottom: 2px solid var(--border-color);
        }
        
        tr:hover {
            background-color: var(--table-hover);
        }
        
        /* Responsive pour les écrans moyens */
        @media (max-width: 1024px) {
            .main-content {
                padding: 1.5rem;
            }
            
            .sidebar {
                width: 220px;
            }
            
            .main-content {
                margin-left: 220px;
                width: calc(100% - 220px);
            }
            
            .stat-number {
                font-size: 1.75rem;
            }
        }
        
        /* Responsive pour les tablettes */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 1rem;
            }
            
            .grid-cols-1 {
                grid-template-columns: 1fr;
            }
            
            .grid-cols-2 {
                grid-template-columns: 1fr;
            }
            
            .grid-cols-4 {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            table {
                min-width: 600px;
            }
            
            .modal-content {
                width: 95%;
                padding: 1.5rem;
                margin: 10% auto;
            }
            
            .theme-switch-nav {
                margin: 0.5rem 0;
            }
        }
        
        /* Responsive pour les mobiles */
        @media (max-width: 480px) {
            .main-content {
                padding: 0.75rem;
            }
            
            .grid-cols-4 {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-icon {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .btn-primary, .btn-success, .btn-danger {
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }
            
            .modal-content {
                width: 98%;
                padding: 1rem;
                margin: 15% auto;
            }
            
            .form-group {
                margin-bottom: 1rem;
            }
            
            .form-input, .form-select, .form-textarea {
                padding: 0.625rem 0.875rem;
                font-size: 0.875rem;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }
            
            .theme-label {
                font-size: 12px;
                margin: 0 5px;
            }
            
            .switch {
                width: 40px;
                height: 20px;
            }
            
            .slider:before {
                height: 14px;
                width: 14px;
                left: 3px;
                bottom: 3px;
            }
            
            input:checked + .slider:before {
                transform: translateX(20px);
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="p-4">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 gradient-bg rounded-xl flex items-center justify-center text-white font-bold text-xl">
                        J
                    </div>
                    <div>
                        <h2 class="font-bold text-lg">Justifly</h2>
                        <p class="text-sm" style="color: var(--text-secondary);">Administrateur</p>
                    </div>
                </div>
            </div>
            
            <!-- Theme Switch -->
            <div class="theme-switch-nav">
                <span class="theme-label"><i class="fas fa-moon"></i></span>
                <label class="switch">
                    <input type="checkbox" id="theme-toggle">
                    <span class="slider"></span>
                </label>
                <span class="theme-label"><i class="fas fa-sun"></i></span>
            </div>
            
            <nav>
                <div class="sidebar-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='admin_students.php'">
                    <i class="fas fa-user-graduate"></i>
                    <span>Gestion étudiants</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='admin_teachers.php'">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Gestion enseignants</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='admin_subjects.php'">
                    <i class="fas fa-book"></i>
                    <span>Gestion matières</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='admin_reports.php'">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </div>
                <div class="sidebar-item" onclick="window.location.href='admin_settings.php'">
                    <i class="fas fa-cog"></i>
                    <span>Paramètres</span>
                </div>
                <div class="sidebar-item mt-8" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </div>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold mb-2">Tableau de bord Administrateur</h1>
                <p style="color: var(--text-secondary);">Département: <?php echo htmlspecialchars($department['name']); ?></p>
            </div>
            <div class="flex gap-3">
                <button class="md:hidden btn-primary" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['success']); ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <i class="fas fa-user-graduate stat-icon" style="color: var(--info-color);"></i>
                <div class="stat-number"><?php echo $stats['total_students']; ?></div>
                <div class="stat-label">Étudiants</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-chalkboard-teacher stat-icon" style="color: var(--success-color);"></i>
                <div class="stat-number"><?php echo $stats['total_teachers']; ?></div>
                <div class="stat-label">Enseignants</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-calendar-times stat-icon" style="color: var(--warning-color);"></i>
                <div class="stat-number"><?php echo $stats['pending_absences']; ?></div>
                <div class="stat-label">En attente</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle stat-icon" style="color: var(--accent-color);"></i>
                <div class="stat-number"><?php echo $stats['approved_absences']; ?></div>
                <div class="stat-label">Approuvées</div>
            </div>
        </div>

        <!-- Pending Absences -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Absences en attente de validation</h2>
                <span class="status-badge status-pending"><?php echo count($pending_absences); ?></span>
            </div>
            
            <div class="table-container">
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Étudiant</th>
                                <th>Matière</th>
                                <th>Période d'absence</th>
                                <th>Justification</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pending_absences)): ?>
                                <tr>
                                    <td colspan="5" class="text-center p-8" style="color: var(--text-muted);">
                                        Aucune absence en attente
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pending_absences as $absence): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <div class="font-semibold"><?php echo htmlspecialchars($absence['first_name'] . ' ' . $absence['last_name']); ?></div>
                                                <div class="text-sm" style="color: var(--text-muted);"><?php echo htmlspecialchars($absence['level_name'] . ' - ' . $absence['sub_department_name']); ?></div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($absence['subject_name']); ?></td>
                                        <td>
                                            <?php if (!empty($absence['date_debut']) && !empty($absence['date_fin'])): ?>
                                                <div><strong>Du:</strong> <?php echo date('d/m/Y', strtotime($absence['date_debut'])); ?></div>
                                                <div><strong>Au:</strong> <?php echo date('d/m/Y', strtotime($absence['date_fin'])); ?></div>
                                                <?php 
                                                $start = new DateTime($absence['date_debut']);
                                                $end = new DateTime($absence['date_fin']);
                                                $diff = $start->diff($end)->days + 1;
                                                ?>
                                                <div class="text-sm" style="color: var(--text-muted);">(<?php echo $diff; ?> jour<?php echo $diff > 1 ? 's' : ''; ?>)</div>
                                            <?php elseif (!empty($absence['date'])): ?>
                                                <?php echo date('d/m/Y', strtotime($absence['date'])); ?>
                                            <?php else: ?>
                                                Non spécifié
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><strong>Motif:</strong> <?php echo htmlspecialchars($absence['justification_reason'] ?: 'Non spécifié'); ?></div>
                                            <?php if (!empty($absence['justification_document'])): ?>
                                                <div style="margin-top: 0.5rem;">
                                                    <a href="uploads/<?php echo htmlspecialchars($absence['justification_document']); ?>" 
                                                       class="text-blue-400 hover:text-blue-300 text-sm" 
                                                       target="_blank">
                                                        <i class="fas fa-paperclip mr-1"></i>Voir document
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="flex gap-2">
                                                <button class="btn-success" onclick="approveAbsence(<?php echo $absence['id']; ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn-danger" onclick="rejectAbsence(<?php echo $absence['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Absences -->
        <div class="mb-8">
            <h2 class="text-xl font-bold mb-4">Absences récemment traitées</h2>
            
            <div class="table-container">
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Étudiant</th>
                                <th>Matière</th>
                                <th>Période</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_absences)): ?>
                                <tr>
                                    <td colspan="4" class="text-center p-8" style="color: var(--text-muted);">
                                        Aucune absence traitée récemment
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_absences as $absence): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <div class="font-semibold"><?php echo htmlspecialchars($absence['first_name'] . ' ' . $absence['last_name']); ?></div>
                                                <div class="text-sm" style="color: var(--text-muted);"><?php echo htmlspecialchars($absence['level_name']); ?></div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($absence['subject_name']); ?></td>
                                        <td>
                                            <?php if (!empty($absence['date_debut']) && !empty($absence['date_fin'])): ?>
                                                <div>Du <?php echo date('d/m/Y', strtotime($absence['date_debut'])); ?></div>
                                                <div>Au <?php echo date('d/m/Y', strtotime($absence['date_fin'])); ?></div>
                                                <?php 
                                                $start = new DateTime($absence['date_debut']);
                                                $end = new DateTime($absence['date_fin']);
                                                $diff = $start->diff($end)->days + 1;
                                                ?>
                                                <div class="text-sm" style="color: var(--text-muted);">(<?php echo $diff; ?> jour<?php echo $diff > 1 ? 's' : ''; ?>)</div>
                                            <?php elseif (!empty($absence['date'])): ?>
                                                <?php echo date('d/m/Y', strtotime($absence['date'])); ?>
                                            <?php else: ?>
                                                Non spécifié
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $absence['status']; ?>">
                                                <?php 
                                                switch($absence['status']) {
                                                    case 'approved': echo 'Approuvée'; break;
                                                    case 'rejected': echo 'Rejetée'; break;
                                                }
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('approveModal')">&times;</span>
            <h2 class="text-xl font-bold mb-4">Approuver l'absence</h2>
            <form id="approveForm" method="POST">
                <input type="hidden" name="absence_id" id="approveAbsenceId">
                <div class="form-group mb-4">
                    <label class="form-label">Message pour les enseignants (optionnel)</label>
                    <textarea class="form-textarea" name="teacher_message" rows="3" placeholder="Ajoutez un message pour les enseignants..."></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="submit" name="approve_absence" class="btn-primary flex-1">
                        <i class="fas fa-check"></i>
                        <span>Approuver</span>
                    </button>
                    <button type="button" onclick="closeModal('approveModal')" class="btn-danger flex-1">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('rejectModal')">&times;</span>
            <h2 class="text-xl font-bold mb-4">Rejeter l'absence</h2>
            <form id="rejectForm" method="POST">
                <input type="hidden" name="absence_id" id="rejectAbsenceId">
                <div class="form-group mb-4">
                    <label class="form-label">Raison du rejet <span class="text-red-500">*</span></label>
                    <textarea class="form-textarea" name="rejection_reason" rows="3" required placeholder="Expliquez la raison du rejet..."></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="submit" name="reject_absence" class="btn-danger flex-1">
                        <i class="fas fa-times"></i>
                        <span>Rejeter</span>
                    </button>
                    <button type="button" onclick="closeModal('rejectModal')" class="btn-primary flex-1">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ===== التحكم في الوضع =====
        const themeToggle = document.getElementById('theme-toggle');
        const html = document.documentElement;

        // تحقق من الوضع المحفوظ في المتصفح
        const currentTheme = localStorage.getItem('theme') || 'dark';
        html.setAttribute('data-theme', currentTheme);
        themeToggle.checked = currentTheme === 'light';

        // عند التبديل
        themeToggle.addEventListener('change', () => {
            const theme = themeToggle.checked ? 'light' : 'dark';
            html.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
        });
        
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        function approveAbsence(id) {
            document.getElementById('approveAbsenceId').value = id;
            document.getElementById('approveModal').style.display = 'block';
        }

        function rejectAbsence(id) {
            document.getElementById('rejectAbsenceId').value = id;
            document.getElementById('rejectModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const approveModal = document.getElementById('approveModal');
            const rejectModal = document.getElementById('rejectModal');
            if (event.target === approveModal) {
                approveModal.style.display = 'none';
            }
            if (event.target === rejectModal) {
                rejectModal.style.display = 'none';
            }
        }
        
        // تحسين تجربة المستخدم على الأجهزة المحمولة
        document.addEventListener('DOMContentLoaded', function() {
            // إغلاق القائمة الجانبية عند النقر على رابط
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            const sidebar = document.getElementById('sidebar');
            
            sidebarItems.forEach(item => {
                item.addEventListener('click', () => {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.remove('open');
                    }
                });
            });
        });
    </script>
</body>
</html>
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

// معالجة إضافة طالب جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $level_id = $_POST['level_id'];
    
    // التحقق من صحة البيانات
    if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($password) || empty($level_id)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        // التحقق من عدم وجود اسم المستخدم أو البريد الإلكتروني مسبقًا
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Ce nom d'utilisateur ou cet email est déjà utilisé.";
        } else {
            // تشفير كلمة المرور
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // بدء المعاملة
            $conn->begin_transaction();
            
            try {
                // إدخال المستخدم في جدول users
                $stmt = $conn->prepare("
                    INSERT INTO users (username, password, email, role, department_id, sub_department_id) 
                    VALUES (?, ?, ?, 'student', ?, ?)
                ");
                $sub_department_id = $_POST['sub_department_id'] ?: null;
                $stmt->bind_param("ssssi", $username, $hashed_password, $email, $department_id, $sub_department_id);
                $stmt->execute();
                $user_id = $conn->insert_id;
                
                // إدخال الطالب في جدول students
                $stmt = $conn->prepare("INSERT INTO students (user_id, first_name, last_name, level_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isssi", $user_id, $first_name, $last_name, $level_id);
                $stmt->execute();
                
                $conn->commit();
                $_SESSION['success'] = "Étudiant ajouté avec succès!";
                header("Location: admin_students.php");
                exit();
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Erreur lors de l'ajout de l'étudiant: " . $e->getMessage();
            }
        }
    }
}

// معالجة تعديل طالب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_student'])) {
    $student_id = $_POST['student_id'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $level_id = $_POST['level_id'];
    
    // التحقق من صحة البيانات
    if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($level_id)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        // التحقق من عدم وجود اسم المستخدم أو البريد الإلكتروني لطالب آخر
        $stmt = $conn->prepare("
            SELECT u.id FROM users u 
            JOIN students s ON u.id = s.user_id 
            WHERE (u.username = ? OR u.email = ?) AND s.id != ?
        ");
        $stmt->bind_param("ssi", $username, $email, $student_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Ce nom d'utilisateur ou cet email est déjà utilisé par un autre étudiant.";
        } else {
            // بدء المعاملة
            $conn->begin_transaction();
            
            try {
                // تحديث جدول students
                $stmt = $conn->prepare("UPDATE students SET first_name = ?, last_name = ?, level_id = ? WHERE id = ?");
                $stmt->bind_param("sssi", $first_name, $last_name, $level_id, $student_id);
                $stmt->execute();
                
                // تحديث جدول users
                $stmt = $conn->prepare("
                    UPDATE users SET username = ?, email = ?, sub_department_id = ? 
                    WHERE id = (SELECT user_id FROM students WHERE id = ?)
                ");
                $sub_department_id = $_POST['sub_department_id'] ?: null;
                $stmt->bind_param("ssii", $username, $email, $sub_department_id, $student_id);
                $stmt->execute();
                
                $conn->commit();
                $_SESSION['success'] = "Étudiant modifié avec succès!";
                header("Location: admin_students.php");
                exit();
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Erreur lors de la modification de l'étudiant: " . $e->getMessage();
            }
        }
    }
}

// معالجة حذف طالب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    $student_id = $_POST['student_id'];
    
    // بدء المعاملة
    $conn->begin_transaction();
    
    try {
        // جلب user_id للطالب
        $stmt = $conn->prepare("SELECT user_id FROM students WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        
        if ($student) {
            $user_id = $student['user_id'];
            
            // حذف الغيابات المرتبطة بالطالب
            $stmt = $conn->prepare("DELETE FROM absences WHERE student_id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            
            // حذف الطالب من جدول students
            $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            
            // حذف المستخدم من جدول users
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            $conn->commit();
            $_SESSION['success'] = "Étudiant supprimé avec succès!";
        } else {
            throw new Exception("Étudiant non trouvé");
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Erreur lors de la suppression de l'étudiant: " . $e->getMessage();
    }
    
    header("Location: admin_students.php");
    exit();
}

// جلب المستويات والأقسام الفرعية للقسم
$stmt = $conn->prepare("
    SELECT l.id, l.name as level_name, sd.id as sub_dept_id, sd.name as sub_dept_name
    FROM levels l
    LEFT JOIN sub_departments sd ON sd.department_id = ?
    ORDER BY l.name, sd.name
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$levels_subdepts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// جلب جميع الطلاب في القسم
$search = $_GET['search'] ?? '';
$filter_level = $_GET['filter_level'] ?? '';

$stmt = $conn->prepare("
    SELECT s.*, u.username, u.email, l.name as level_name, sd.name as sub_department_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN levels l ON s.level_id = l.id
    LEFT JOIN sub_departments sd ON u.sub_department_id = sd.id
    WHERE u.department_id = ?
    AND (s.first_name LIKE ? OR s.last_name LIKE ? OR u.username LIKE ?)
    " . ($filter_level ? "AND s.level_id = ?" : "") . "
    ORDER BY s.first_name, s.last_name
");

$search_param = "%$search%";
if ($filter_level) {
    $stmt->bind_param("isssi", $department_id, $search_param, $search_param, $search_param, $filter_level);
} else {
    $stmt->bind_param("isss", $department_id, $search_param, $search_param, $search_param);
}
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// تجميع المستويات المتاحة
$levels = [];
foreach ($levels_subdepts as $item) {
    if (!isset($levels[$item['id']])) {
        $levels[$item['id']] = $item['level_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Étudiants - Justifly</title>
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
        
        .table-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 32px var(--shadow-color);
            transition: all 0.3s ease;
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
        
        .btn-warning {
            background: rgba(251, 191, 36, 0.2);
            border: 1px solid rgba(251, 191, 36, 0.3);
            color: #fbbf24;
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
        
        .btn-warning:hover {
            background: rgba(251, 191, 36, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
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
            margin: 5% auto;
            padding: 2rem;
            border-radius: 16px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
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
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--accent-color);
            background: var(--bg-card-hover);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        
        .search-filter-container {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 32px var(--shadow-color);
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
        
        .alert-danger {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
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
            
            .grid-cols-1 {
                grid-template-columns: 1fr;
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
            
            .btn-primary, .btn-success, .btn-warning, .btn-danger {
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
            
            .form-input, .form-select {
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
                <div class="sidebar-item" onclick="window.location.href='admin_dashboard.php'">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </div>
                <div class="sidebar-item active">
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
                <h1 class="text-3xl font-bold mb-2">Gestion des Étudiants</h1>
                <p style="color: var(--text-secondary);">Gérez les étudiants de votre département</p>
            </div>
            <div class="flex gap-3">
                <button class="md:hidden btn-primary" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    <span>Ajouter un étudiant</span>
                </button>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['success']); ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Search and Filter -->
        <div class="search-filter-container">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary);">Rechercher</label>
                    <input type="text" class="form-input" id="searchInput" placeholder="Nom, prénom, username..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-secondary);">Filtrer par niveau</label>
                    <select class="form-select" id="levelFilter">
                        <option value="">Tous les niveaux</option>
                        <?php foreach ($levels as $id => $name): ?>
                            <option value="<?php echo $id; ?>" <?php echo $filter_level == $id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button class="btn-primary w-full" onclick="filterStudents()">
                        <i class="fas fa-search"></i>
                        <span>Rechercher</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Students Table -->
        <div class="table-container">
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Niveau</th>
                            <th>Spécialité</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="6" class="text-center p-8" style="color: var(--text-muted);">
                                    Aucun étudiant trouvé
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td>
                                        <div class="font-semibold"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                        <div class="text-sm" style="color: var(--text-muted);">ID: <?php echo $student['id']; ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['username']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo htmlspecialchars($student['level_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['sub_department_name'] ?: 'Non spécifié'); ?></td>
                                    <td>
                                        <div class="flex gap-2">
                                            <button class="btn-warning" onclick="editStudent(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-danger" onclick="deleteStudent(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-trash"></i>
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

    <!-- Add Student Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addModal')">&times;</span>
            <h2 class="text-xl font-bold mb-4">Ajouter un étudiant</h2>
            <form method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Prénom <span class="text-red-500">*</span></label>
                        <input type="text" class="form-input" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom <span class="text-red-500">*</span></label>
                        <input type="text" class="form-input" name="last_name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username <span class="text-red-500">*</span></label>
                        <input type="text" class="form-input" name="username" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email <span class="text-red-500">*</span></label>
                        <input type="email" class="form-input" name="email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mot de passe <span class="text-red-500">*</span></label>
                        <input type="password" class="form-input" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Niveau <span class="text-red-500">*</span></label>
                        <select class="form-select" name="level_id" required>
                            <option value="">Sélectionnez un niveau</option>
                            <?php foreach ($levels as $id => $name): ?>
                                <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group md:col-span-2">
                        <label class="form-label">Spécialité (optionnel)</label>
                        <select class="form-select" name="sub_department_id">
                            <option value="">Sélectionnez une spécialité</option>
                            <?php 
                            $current_level = null;
                            foreach ($levels_subdepts as $item): 
                                if ($current_level != $item['id']) {
                                    $current_level = $item['id'];
                                    echo '<optgroup label="' . htmlspecialchars($item['level_name']) . '">';
                                }
                                if ($item['sub_dept_id']) {
                                    echo '<option value="' . $item['sub_dept_id'] . '">' . htmlspecialchars($item['sub_dept_name']) . '</option>';
                                }
                                if (!isset($levels_subdepts[array_search($item, $levels_subdepts) + 1]) || 
                                    $levels_subdepts[array_search($item, $levels_subdepts) + 1]['id'] != $item['id']) {
                                    echo '</optgroup>';
                                }
                            endforeach; 
                            ?>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="add_student" class="btn-primary flex-1">
                        <i class="fas fa-plus"></i>
                        <span>Ajouter</span>
                    </button>
                    <button type="button" onclick="closeModal('addModal')" class="btn-danger flex-1">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editModal')">&times;</span>
            <h2 class="text-xl font-bold mb-4">Modifier un étudiant</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="student_id" id="editStudentId">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Prénom <span class="text-red-500">*</span></label>
                        <input type="text" class="form-input" name="first_name" id="editFirstName" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom <span class="text-red-500">*</span></label>
                        <input type="text" class="form-input" name="last_name" id="editLastName" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username <span class="text-red-500">*</span></label>
                        <input type="text" class="form-input" name="username" id="editUsername" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email <span class="text-red-500">*</span></label>
                        <input type="email" class="form-input" name="email" id="editEmail" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Niveau <span class="text-red-500">*</span></label>
                        <select class="form-select" name="level_id" id="editLevelId" required>
                            <option value="">Sélectionnez un niveau</option>
                            <?php foreach ($levels as $id => $name): ?>
                                <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Spécialité (optionnel)</label>
                        <select class="form-select" name="sub_department_id" id="editSubDeptId">
                            <option value="">Sélectionnez une spécialité</option>
                            <?php 
                            $current_level = null;
                            foreach ($levels_subdepts as $item): 
                                if ($current_level != $item['id']) {
                                    $current_level = $item['id'];
                                    echo '<optgroup label="' . htmlspecialchars($item['level_name']) . '">';
                                }
                                if ($item['sub_dept_id']) {
                                    echo '<option value="' . $item['sub_dept_id'] . '">' . htmlspecialchars($item['sub_dept_name']) . '</option>';
                                }
                                if (!isset($levels_subdepts[array_search($item, $levels_subdepts) + 1]) || 
                                    $levels_subdepts[array_search($item, $levels_subdepts) + 1]['id'] != $item['id']) {
                                    echo '</optgroup>';
                                }
                            endforeach; 
                            ?>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="edit_student" class="btn-primary flex-1">
                        <i class="fas fa-save"></i>
                        <span>Enregistrer</span>
                    </button>
                    <button type="button" onclick="closeModal('editModal')" class="btn-danger flex-1">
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

        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function editStudent(id) {
            // Fetch student data via AJAX
            fetch(`get_student_data.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('editStudentId').value = data.id;
                    document.getElementById('editFirstName').value = data.first_name;
                    document.getElementById('editLastName').value = data.last_name;
                    document.getElementById('editUsername').value = data.username;
                    document.getElementById('editEmail').value = data.email;
                    document.getElementById('editLevelId').value = data.level_id;
                    document.getElementById('editSubDeptId').value = data.sub_department_id || '';
                    document.getElementById('editModal').style.display = 'block';
                })
                .catch(error => {
                    alert('Erreur lors du chargement des données de l\'étudiant');
                });
        }

        function deleteStudent(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cet étudiant? Cette action est irréversible.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="delete_student" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function filterStudents() {
            const search = document.getElementById('searchInput').value;
            const level = document.getElementById('levelFilter').value;
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (level) params.append('filter_level', level);
            window.location.href = `admin_students.php?${params.toString()}`;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target === addModal) {
                addModal.style.display = 'none';
            }
            if (event.target === editModal) {
                editModal.style.display = 'none';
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
            
            // تعديل حجم الجدول ليتناسب مع الشاشة
            const tableContainer = document.querySelector('.table-container');
            if (tableContainer && window.innerWidth <= 768) {
                tableContainer.style.padding = '0.5rem';
            }
        });
    </script>
</body>
</html>
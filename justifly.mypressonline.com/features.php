<?php
// features.php
session_start();
?>
<!DOCTYPE html>
<html lang="ar" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fonctionnalités de la plateforme - Justifly </title>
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
        }

        /* Light Mode - مستوحى من الصفحة الجديدة */
        [data-theme="light"] {
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-card: rgba(255, 255, 255, 0.8);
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
        
        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .glass-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.5s ease;
        }
        
        .glass-card:hover::before {
            opacity: 1;
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(102, 126, 234, 0.2);
            border-color: rgba(102, 126, 234, 0.3);
        }
        
        .nav-item {
            position: relative;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .nav-item::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }
        
        .nav-item:hover::after {
            width: 100%;
        }
        
        .feature-icon {
            width: 100px;
            height: 100px;
            background: rgba(102, 126, 234, 0.1);
            border: 2px solid rgba(102, 126, 234, 0.3);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        
        .feature-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%);
            transform: translate(-50%, -50%);
            transition: all 0.5s ease;
        }
        
        .feature-icon:hover::before {
            width: 100px;
            height: 100px;
        }
        
        .feature-icon:hover {
            transform: rotateY(180deg) scale(1.1);
            background: rgba(102, 126, 234, 0.2);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .feature-icon i {
            font-size: 2.5rem;
            z-index: 1;
            transition: all 0.3s ease;
        }
        
        .feature-icon:hover i {
            transform: scale(1.2);
        }
        
        .gradient-text {
            background: var(--gradient-secondary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .step-number {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
            margin: 0 auto 20px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
        }
        
        .step-number:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
        }
        
        .feature-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .feature-image:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .floating-shape {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
            animation: float 20s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) translateX(0px) rotate(0deg); }
            33% { transform: translateY(-30px) translateX(30px) rotate(120deg); }
            66% { transform: translateY(30px) translateX(-30px) rotate(240deg); }
        }
        
        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(102, 126, 234, 0.6);
            border-radius: 50%;
            pointer-events: none;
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
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .theme-label {
            margin: 0 5px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 40px;
            height: 20px;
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
            height: 14px;
            width: 14px;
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
            transform: translateX(20px);
        }
        
        /* Responsive pour les écrans moyens */
        @media (max-width: 1024px) {
            .text-7xl { font-size: 5rem !important; }
            .text-8xl { font-size: 6rem !important; }
            .max-w-7xl { padding-left: 2rem; padding-right: 2rem; }
        }
        
        /* Responsive pour les tablettes */
        @media (max-width: 768px) {
            /* Titres */
            .text-7xl { font-size: 3.5rem !important; }
            .text-8xl { font-size: 4rem !important; }
            .text-5xl { font-size: 2.5rem !important; }
            .text-3xl { font-size: 1.5rem !important; }
            .text-2xl { font-size: 1.25rem !important; }
            .text-xl { font-size: 1rem !important; }
            
            /* Grilles */
            .grid-cols-2 { grid-template-columns: 1fr !important; }
            .grid-cols-3 { grid-template-columns: 1fr !important; }
            .grid-cols-4 { grid-template-columns: repeat(2, 1fr) !important; }
            
            /* Espacements */
            .py-20 { padding-top: 3rem !important; padding-bottom: 3rem !important; }
            .mb-16 { margin-bottom: 2rem !important; }
            .mb-12 { margin-bottom: 1.5rem !important; }
            .mb-8 { margin-bottom: 1rem !important; }
            .px-4 { padding-left: 1rem !important; padding-right: 1rem !important; }
            
            /* Cartes */
            .p-32 { padding: 1.5rem !important; }
            .p-24 { padding: 1rem !important; }
            .p-40 { padding: 1.5rem !important; }
            
            /* Icônes */
            .feature-icon { 
                width: 60px !important; 
                height: 60px !important;
            }
            .feature-icon i { font-size: 1.5rem !important; }
            .step-number { 
                width: 40px !important; 
                height: 40px !important;
                font-size: 1.2rem !important;
            }
            
            /* Animations */
            .floating-shapes, .floating-icon, .interactive-bg { 
                display: none;
            }
            
            /* Navigation - Cacher le menu desktop sur mobile */
            nav .ml-10 {
                display: none !important;
            }
            
            /* Style du menu mobile */
            #mobile-menu {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                z-index: 50;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }
        }
        
        /* Responsive pour les mobiles */
        @media (max-width: 480px) {
            /* Titres */
            .text-7xl { font-size: 2.5rem !important; }
            .text-8xl { font-size: 3rem !important; }
            .text-5xl { font-size: 2rem !important; }
            
            /* Grilles */
            .grid-cols-4 { grid-template-columns: 1fr !important; }
            
            /* Espacements */
            .py-20 { padding-top: 2rem !important; padding-bottom: 2rem !important; }
            .mb-16 { margin-bottom: 1.5rem !important; }
            
            /* Cartes */
            .glass-card { 
                padding: 1rem !important; 
            }
            
            /* Theme switch */
            .theme-switch-nav {
                padding: 2px;
            }
            
            .theme-label {
                font-size: 12px;
                margin: 0 3px;
            }
            
            .switch {
                width: 30px;
                height: 15px;
            }
            
            .slider:before {
                height: 11px;
                width: 11px;
                left: 2px;
                bottom: 2px;
            }
            
            input:checked + .slider:before {
                transform: translateX(15px);
            }
        }
    </style>
</head>
<body>
    <!-- Floating shapes for visual interest -->
    <div class="floating-shape w-96 h-96 top-10 right-10 opacity-20"></div>
    <div class="floating-shape w-64 h-64 bottom-10 left-10 opacity-20" style="animation-delay: 5s;"></div>
    <div class="floating-shape w-80 h-80 top-1/2 left-1/2 opacity-15" style="animation-delay: 2s;"></div>
    
    <!-- Particles container -->
    <div id="particles"></div>
    
    <!-- Navigation -->
    <nav class="sticky top-0 z-50 border-b backdrop-filter backdrop-blur-lg shadow-lg" style="background-color: var(--nav-bg); border-color: var(--nav-border);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <div class="w-10 h-10 gradient-bg rounded-lg flex items-center justify-center mr-3">
                            <span class="text-white font-bold text-xl">J</span>
                        </div>
                        <span class="text-2xl font-bold gradient-text">Justifly</span>
                    </div>
                </div>
                
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-8">
                        <a href="index.php" class="nav-item px-3 py-2 font-medium" style="color: var(--text-secondary);">Accueil</a>
                        <a href="about_us.php" class="nav-item px-3 py-2 font-medium" style="color: var(--text-secondary);">À propos</a>
                        <a href="features.php" class="nav-item px-3 py-2 font-medium" style="color: var(--text-secondary);">اFonctionnalités</a>
                        <a href="contact.php" class="nav-item px-3 py-2 font-medium" style="color: var(--text-secondary);">Contactez-nous</a>
                        <a href="chatbot/chatbot.html" class="nav-item px-3 py-2 font-medium" style="color: var(--text-secondary);">Assistant IA</a>
                        <a href="index2.php" class="gradient-bg hover:opacity-90 text-white px-4 py-2 rounded-lg font-medium transition duraVoir le total des jours d4absence par mati7retion-300 transform hover:scale-105">Se connecter</a>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">

                    
                    <!-- Theme Switch -->
                    <div class="theme-switch-nav">
                        <span class="theme-label"><i class="fas fa-moon"></i></span>
                        <label class="switch">
                            <input type="checkbox" id="theme-toggle">
                            <span class="slider"></span>
                        </label>
                        <span class="theme-label"><i class="fas fa-sun"></i></span>
                    </div>
                </div>
                
                <!-- Bouton hamburger pour mobile -->
                <button id="mobile-menu-btn" class="md:hidden focus:outline-none" style="color: var(--text-secondary);">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        
        <!-- Menu mobile -->
        <div id="mobile-menu" class="md:hidden hidden backdrop-filter backdrop-blur-lg" style="background-color: var(--bg-secondary); border-top-color: var(--border-color);">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <a href="index.php" class="block px-3 py-2 font-medium" style="color: var(--text-secondary);">Accueil</a>
                <a href="about_us.php" class="block px-3 py-2 font-medium" style="color: var(--text-secondary);">À propos</a>
                <a href="features.php" class="block px-3 py-2 font-medium" style="color: var(--text-secondary);">Fonctionnalités</a>
                <a href="contact.php" class="block px-3 py-2 font-medium" style="color: var(--text-secondary);">Contactez-nous</a>
                <a href="chatbot/chatbot.html" class="block px-3 py-2 font-medium" style="color: var(--text-secondary);">Assistant IA</a>
                <a href="login.php" class="block gradient-bg hover:opacity-90 text-white px-4 py-2 rounded-lg font-medium transition duration-300 transform hover:scale-105 mt-2">Se connecter</a>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="min-h-screen py-12 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Hero Section -->
            <div class="text-center mb-16">
                <h1 class="text-6xl font-bold mb-4">
                    <span class="gradient-text">Comment utiliser la plateforme</span>
                </h1>
                <p class="text-xl max-w-2xl mx-auto" style="color: var(--text-secondary);">
                 Découvrez comment Justifly vous aide à gérer les absences et justificatifs facilement et efficacement
                </p>
                <div class="w-32 h-1 gradient-bg mx-auto rounded mt-6"></div>
            </div>

            <!-- Features Section -->
            <div class="space-y-16">
                <!-- Feature 1 -->
                <div class="grid lg:grid-cols-2 gap-8 items-center">
                    <div class="order-2 lg:order-1">
                        <div class="glass-card p-8">
                            <div class="step-number">1</div>
                            <h2 class="text-3xl font-bold mb-4" style="color: var(--text-primary);">Connexion</h2>
                            <p class="text-lg mb-4" style="color: var(--text-secondary);">
                               Connectez-vous à votre compte en utilisant les identifiants fournis par l'université. Si vous êtes unnouvel utilisateur, vous pouvez contacter l'administration universitaire pour obtenir un compte
                            </p>
                            <ul class="space-y-2" style="color: var(--text-secondary);">
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>choisis votre role 'etudiant' ou 'enseignant</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Utilisez le nom utilisateur et le mot de passe</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>En cas d'oubli du mot de passe, vous pouvez le récupérer facilement</li>
                            </ul>
                        </div>
                    </div>
                    <div class="order-1 lg:order-2">
                        <img src="a6.png" alt="تسجيل الدخول" class="feature-image">
                    </div>
                </div>

                <!-- Feature 2 -->
                <div class="grid lg:grid-cols-2 gap-8 items-center">
                    <div>
                        <img src="a1.png" alt="لوحة التحكم" class="feature-image">
                    </div>
                    <div>
                        <div class="glass-card p-8">
                            <div class="step-number">2</div>
                            <h2 class="text-3xl font-bold mb-4" style="color: var(--text-primary);">Tableau de bord</h2>
                            <p class="text-lg mb-4" style="color: var(--text-secondary);">
                               apres vous  être connecté, vous accéderez à votre tableau de bord où vous pouvez consulter toutes vos informations académiques et votre historique d'absences."
                            </p>
                            <ul class="space-y-2" style="color: var(--text-secondary);">
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Consulter l'historique des absences et justificatifs</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>access a le profile </li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Voir les notifications et alertes importantes</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Feature 3 -->
                <div class="grid lg:grid-cols-2 gap-8 items-center">
                    <div class="order-2 lg:order-1">
                        <div class="glass-card p-8">
                            <div class="step-number">3</div>
                            <h2 class="text-3xl font-bold mb-4" style="color: var(--text-primary);">Ajouter un justificatif</h2>
                            <p class="text-lg mb-4" style="color: var(--text-secondary);">
                               Depuis le tableau de bord, vous pouvez facilement ajouter un justificatif d'absence pour n'importequelle matière. Il vous suffit de choisir la matière et la date, de fournir la raison et de joindre les documents requis.
                            </p>
                            <ul class="space-y-2" style="color: var(--text-secondary);">
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Choisissez la matière et la date dans la liste</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Écrivez clairement la raison de l'absence</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Joignez les documents justificatifs (certificat médical, etc.)</li>
                            </ul>
                        </div>
                    </div>
                    <div class="order-1 lg:order-2">
                        <img src="a3.png" alt="إضافة تبرير" class="feature-image">
                    </div>
                </div>

                <!-- Feature 4 -->
                <div class="grid lg:grid-cols-2 gap-8 items-center">
                    <div>
                        <img src="a4.png" alt="تتبع الطلبات" class="feature-image">
                    </div>
                    <div>
                        <div class="glass-card p-8">
                            <div class="step-number">4</div>
                            <h2 class="text-3xl font-bold mb-4" style="color: var(--text-primary);">Suivi les absences</h2>
                            <p class="text-lg mb-4" style="color: var(--text-secondary);">
                                Vous pouvez suivre l'état de toutes les absences  et savoir si elles ont été acceptées ou refusées par l'administration
                            </p>
                            <ul class="space-y-2" style="color: var(--text-secondary);">
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Vous pouvez suivre les justifications accepter par l'administration</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Recevoir des notifications </li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>consulter l'emploie du temp </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Feature 5 -->
                <div class="grid lg:grid-cols-2 gap-8 items-center">
                    <div class="order-2 lg:order-1">
                        <div class="glass-card p-8">
                            <div class="step-number">5</div>
                            <h2 class="text-3xl font-bold mb-4" style="color: var(--text-primary);">Rapports et statistiques</h2>
                            <p class="text-lg mb-4" style="color: var(--text-secondary);">
                               Obtenez des rapports d2taill2s survotre historique d'absences et des statistiques pour suivre les performance d'etudiant
                            </p>
                            <ul class="space-y-2" style="color: var(--text-secondary);">
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Voir le total des jours d'absence par matiere</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Telecharger des rapports</li>
                                <li><i class="fas fa-check-circle text-green-400 ml-2"></i>Comparer l'historique des absencesة</li>
                            </ul>
                        </div>
                    </div>
                    <div class="order-1 lg:order-2">
                        <img src="a5.png" alt="التقارير والإحصائيات" class="feature-image">
                    </div>
                </div>
            </div>

            <!-- CTA Section -->
            <div class="mt-20 text-center">
                <div class="glass-card p-12">
                    <h2 class="text-4xl font-bold mb-4" style="color: var(--text-primary);">Prêt a commencer <</h2>
                    <p class="text-xl mb-8" style="color: var(--text-secondary);">
                      Rejoignez les etudiants et enseignt qui utilisent Justiflypour gerer leurs absences facilement
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <a href="index2.php" class="gradient-bg hover:opacity-90 text-white px-8 py-4 rounded-lg font-medium text-lg transition duration-300 transform hover:scale-105">
                            Se connecter maintenant
                        </a>
                        <a href="contact.php" class="border-2 border-purple-500 text-purple-500 hover:bg-purple-500 hover:text-white px-8 py-4 rounded-lg font-medium text-lg transition duration-300 transform hover:scale-105" style="border-color: var(--accent-color); color: var(--accent-color);">
                            Demander de l'aide
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="py-8 border-t mt-12" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-secondary);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="flex items-center mb-4 md:mb-0">
                    <div class="w-8 h-8 gradient-bg rounded-lg flex items-center justify-center mr-2">
                        <span class="text-white font-bold">J</span>
                    </div>
                    <span class="text-lg font-bold" style="color: var(--text-primary);">Justifly</span>
                </div>
                
                <div class="text-center md:text-left">
                    <p>&copy; 2025 Justifly. Tous droits reserves.</p>
                </div>
                
                <div class="flex space-x-4 mt-4 md:mt-0">
                    <a href="#" class="transition" style="color: var(--text-secondary);"><i class="fab fa-linkedin"></i></a>
                    <a href="#" class="transition" style="color: var(--text-secondary);"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="transition" style="color: var(--text-secondary);"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="transition" style="color: var(--text-secondary);"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
    </footer>
    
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
        
        // Create floating particles
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 5 + 's';
                particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
                particlesContainer.appendChild(particle);
            }
        }
        
        // Animate particles
        function animateParticles() {
            const particles = document.querySelectorAll('.particle');
            particles.forEach(particle => {
                const duration = Math.random() * 10 + 10;
                const delay = Math.random() * 5;
                
                particle.style.animation = `floatParticle ${duration}s ${delay}s infinite ease-in-out`;
            });
        }
        
        // Add particle animation keyframes
        const style = document.createElement('style');
        style.textContent = `
            @keyframes floatParticle {
                0%, 100% {
                    transform: translateY(0) translateX(0);
                    opacity: 0;
                }
                10% {
                    opacity: 1;
                }
                90% {
                    opacity: 1;
                }
                100% {
                    transform: translateY(-100vh) translateX(50px);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Initialize particles on load
        window.addEventListener('load', () => {
            createParticles();
            animateParticles();
        });
        
        // Add hover effect to cards
        document.querySelectorAll('.glass-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
        
        // Fonctionnalité du menu mobile
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            const mobileMenu = document.getElementById('mobile-menu');
            mobileMenu.classList.toggle('hidden');
        });
        
        // Fermer le menu mobile lors du clic sur un lien
        document.querySelectorAll('#mobile-menu a').forEach(link => {
            link.addEventListener('click', function() {
                const mobileMenu = document.getElementById('mobile-menu');
                mobileMenu.classList.add('hidden');
            });
        });
    </script>
</body>
</html>
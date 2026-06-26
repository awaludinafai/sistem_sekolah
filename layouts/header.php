<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SMS (School Management System)</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        html, body {
            min-height: 100%;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f4f6f9;
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .d-flex {
            flex: 1;
            display: flex;
            min-height: 0;
        }
        
        /* Sidebar Styling */
        .sidebar {
            width: 250px;
            background: #0d6efd;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
            transition: all 0.3s;
            overflow-y: auto;
            white-space: nowrap;
        }
        .sidebar .logo {
            padding: 8px;
            background: #ffffff;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            border-bottom: none;
            overflow: visible;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }
        .sidebar .logo img {
            width: auto;
            max-width: 100%;
            height: 140px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar ul li a {
            color: #ffffff;
            text-decoration: none;
            padding: 14px 20px;
            display: block;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            transition: all 0.2s ease-in-out;
            white-space: nowrap;
            font-weight: 600;
            font-size: 0.98rem;
            letter-spacing: 0.2px;
            text-shadow: 0 1px 0 rgba(0,0,0,0.12);
        }
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background: rgba(255,255,255,0.06);
            color: #fff;
            border-left: 4px solid rgba(255,255,255,0.18);
            box-shadow: inset 0 0 8px rgba(0,0,0,0.06);
        }
        .sidebar ul li a i {
            width: 28px;
            margin-right: 12px;
            text-align: center;
            color: rgba(255,255,255,0.95);
        }
        .sidebar ul li a.d-flex {
            gap: 8px;
        }
        .sidebar .submenu {
            list-style: none;
            padding-left: 0;
            margin: 0;
            overflow: hidden;
        }
        .sidebar .submenu li a {
            padding: 12px 35px;
            font-size: 0.95rem;
            color: #e7f1ff;
            background: rgba(13,110,253,0.12);
        }
        .sidebar .submenu li a:hover,
        .sidebar .submenu li a.active {
            color: white;
            background: rgba(11,94,215,0.25);
        }
        .sidebar a[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .top-navbar .title-app {
            color: #000000;
            font-size: 24px;
            letter-spacing: 0.2px;
            font-weight: 700;
        }
        .top-navbar .title-app .title-em {
            color: #0d6efd;
            font-weight: 800;
        }
        .content-area {
            flex: 1;
            min-height: 0;
        }
        
        /* Top Navbar */
        .top-navbar {
            position: sticky;
            top: 0;
            z-index: 1100;
            background: white !important;
            color: #000;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-profile img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .content-area {
            padding: 30px;
            padding-bottom: 80px;
        }
        
        /* Cards & Stats */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            display: flex;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-right: 20px;
        }
        .bg-primary-light { background: linear-gradient(135deg, #3498db, #2980b9); }
        .bg-success-light { background: linear-gradient(135deg, #2ecc71, #27ae60); }
        .bg-warning-light { background: linear-gradient(135deg, #f1c40f, #f39c12); }
        .bg-danger-light { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        
        .stat-details h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }
        .stat-details p {
            margin: 0;
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
            text-transform: uppercase;
        }

        /* Utilities */
        .card-custom {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: none;
            margin-bottom: 30px;
        }
        .card-header-custom {
            background: transparent;
            border-bottom: 1px solid #ecf0f1;
            padding: 20px 25px;
            font-weight: 600;
            color: #2c3e50;
        }
        .card-body-custom {
            padding: 25px;
        }
        .chart-panel {
            position: relative;
            width: 100%;
            min-height: 180px;
            height: 200px;
            max-height: 240px;
            padding: 0;
        }
        .chart-panel canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar-toggler {
                display: block !important;
            }
        }
        .sidebar-toggler {
            display: block;
            cursor: pointer;
            font-size: 24px;
            color: #2c3e50;
        }
        .footer-bar {
            background: white;
            padding: 14px 0;
            text-align: center;
            color: #495057;
            font-size: 0.95rem;
            border-top: 1px solid #dee2e6;
        }
        .footer-bar a {
            color: #0d6efd;
            text-decoration: none;
        }
        .footer-bar a:hover {
            text-decoration: underline;
        }

        /* Sidebar Collapse System */
        @media (min-width: 768px) {
            body.sidebar-collapsed .sidebar {
                width: 70px !important;
            }
            body.sidebar-collapsed .main-content {
                margin-left: 70px !important;
            }
            body.sidebar-collapsed .sidebar .menu-text {
                display: none !important;
            }
            body.sidebar-collapsed .sidebar .logo {
                padding: 5px !important;
            }
            body.sidebar-collapsed .sidebar .logo img {
                height: 40px !important;
            }
            body.sidebar-collapsed .sidebar ul li a {
                display: block !important;
                text-align: center !important;
                padding: 14px 0 !important;
            }
            body.sidebar-collapsed .sidebar ul li a i {
                margin-right: 0 !important;
                font-size: 1.2rem !important;
            }
            body.sidebar-collapsed .sidebar ul li a .fa-chevron-down {
                display: none !important;
            }
            body.sidebar-collapsed .sidebar .submenu {
                display: none !important;
            }
        }
    </style>
    <script>
        // Persistent Sidebar Collapse
        function initSidebar() {
            var sidebarToggler = document.querySelector('.sidebar-toggler');
            
            if (sidebarToggler) {
                // Redefine the click event
                sidebarToggler.removeAttribute('onclick');
                sidebarToggler.addEventListener('click', function() {
                    if (window.innerWidth > 768) {
                        document.body.classList.toggle('sidebar-collapsed');
                        var collapsed = document.body.classList.contains('sidebar-collapsed');
                        localStorage.setItem('sidebar_collapsed', collapsed);
                    } else {
                        document.getElementById('sidebar').classList.toggle('active');
                    }
                });
            }
        }
        document.addEventListener('DOMContentLoaded', initSidebar);
    </script>
</head>
<body>
<script>
    if (localStorage.getItem('sidebar_collapsed') === 'true' && window.innerWidth > 768) {
        document.body.classList.add('sidebar-collapsed');
    }
</script>
<div class="d-flex">

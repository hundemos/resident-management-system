<?php
// includes/sidebar.php - Role‑Based Sidebar with Logout
$user_role = $_SESSION['user_role'] ?? 'viewer';
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>

<nav class="sidebar-nav">
    <div class="list-group list-group-flush">

        <!-- DASHBOARD – all staff -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <a href="/resident_system/index.php" class="list-group-item list-group-item-action">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
        <?php endif; ?>

        <!-- RESIDENTS -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-users me-2"></i> Residents
            </div>
            <a href="/resident_system/modules/resident/view.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-list me-2"></i> View Residents
            </a>
            <a href="/resident_system/modules/resident/add.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-user-plus me-2"></i> Add Resident
            </a>
            <a href="/resident_system/modules/resident/search.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-search me-2"></i> Advanced Search
            </a>
        <?php endif; ?>

        <!-- ID CARDS -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-id-card me-2"></i> ID Cards
            </div>
            <a href="/resident_system/modules/idcard/issue.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-id-card me-2"></i> Issue ID Card
            </a>
            <a href="/resident_system/modules/idcard/renew.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-sync me-2"></i> Renew ID Card
            </a>
        <?php endif; ?>

        <!-- HOUSING -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-home me-2"></i> Housing
            </div>
            <a href="/resident_system/modules/house/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-building me-2"></i> Manage Houses
            </a>
        <?php endif; ?>

        <!-- FAMILIES -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-users me-2"></i> Families
            </div>
            <a href="/resident_system/modules/family/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-users me-2"></i> Manage Families
            </a>
        <?php endif; ?>

        <!-- COMMUNITY -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-globe me-2"></i> Community
            </div>
            <a href="/resident_system/modules/community/announcements/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-bullhorn me-2"></i> Announcements
            </a>
            <a href="/resident_system/modules/community/events/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-calendar-alt me-2"></i> Events
            </a>
        <?php endif; ?>

        <!-- SOCIAL SUPPORT -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-hand-holding-heart me-2"></i> Social Support
            </div>
            <a href="/resident_system/modules/community/support/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-heartbeat me-2"></i> Vulnerable Residents
            </a>
        <?php endif; ?>

        <!-- REQUESTS -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-file-alt me-2"></i> Requests
            </div>
            <a href="/resident_system/modules/requests/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-paper-plane me-2"></i> All Requests
            </a>
            <a href="/resident_system/modules/requests/index.php?status=pending" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-clock me-2"></i> Pending Requests
            </a>
        <?php endif; ?>

        <!-- APPOINTMENTS -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-calendar-check me-2"></i> Appointments
            </div>
            <a href="/resident_system/modules/appointments/manage.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-list me-2"></i> Manage Appointments
            </a>
        <?php endif; ?>

        <!-- DOCUMENTS -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-file-alt me-2"></i> Documents
            </div>
            <a href="/resident_system/modules/documents/upload.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-upload me-2"></i> Upload Document
            </a>
            <a href="/resident_system/modules/documents/list.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-folder-open me-2"></i> All Documents
            </a>
        <?php endif; ?>

        <!-- REPORTS -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-chart-line me-2"></i> Reports
            </div>
            <a href="/resident_system/modules/reports/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-chart-bar me-2"></i> Report Dashboard
            </a>
            <a href="/resident_system/modules/reports/export.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-download me-2"></i> Export Data
            </a>
        <?php endif; ?>

        <!-- ADMINISTRATION (super_admin only) -->
        <?php if ($user_role == 'super_admin'): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-cog me-2"></i> Administration
            </div>
            <a href="/resident_system/modules/users/manage.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-users-cog me-2"></i> Manage Users
            </a>
            <a href="/resident_system/modules/settings/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-sliders-h me-2"></i> System Settings
            </a>
        <?php endif; ?>

        <!-- HELP (all staff) -->
        <?php if (in_array($user_role, ['super_admin', 'kebele_manager', 'registration_officer', 'data_clerk'])): ?>
            <div class="list-group-item bg-light fw-bold mt-2">
                <i class="fas fa-question-circle me-2"></i> Help
            </div>
            <a href="/resident_system/modules/help/index.php" class="list-group-item list-group-item-action ps-4">
                <i class="fas fa-book me-2"></i> Help & Documentation
            </a>
        <?php endif; ?>

        <!-- LOGOUT BUTTON (always visible at the bottom) -->
        <div class="mt-3 pt-2 border-top">
            <a href="/resident_system/logout.php" class="list-group-item list-group-item-action text-danger">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </div>

    </div>
</nav>

<style>
    .sidebar-nav {
        position: sticky;
        top: 20px;
        max-height: calc(100vh - 100px);
        overflow-y: auto;
    }

    .sidebar-nav .list-group-item {
        border: none;
        background: transparent;
        padding: 10px 15px;
        color: #333;
        text-decoration: none;
        transition: all 0.2s;
    }

    .sidebar-nav .list-group-item:hover {
        background: #e9ecef;
        border-radius: 8px;
    }

    .sidebar-nav .bg-light {
        background: #e9ecef !important;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.5px;
        margin-top: 8px;
        border-radius: 5px;
        color: #495057;
    }

    .sidebar-nav .text-danger {
        color: #dc3545 !important;
    }

    @media (max-width: 768px) {
        .sidebar-nav {
            display: none;
        }
    }
</style>
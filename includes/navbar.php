<?php
// includes/navbar.php - ENGLISH ONLY (NO LANGUAGE DEPENDENCY)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="/resident_system/index.php">
            <i class="fas fa-building"></i> Resident Management System
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/resident_system/index.php">Dashboard</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="residentDropdown" role="button" data-bs-toggle="dropdown">Residents</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/resident_system/modules/resident/add.php">Add Resident</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/resident/view.php">View Residents</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/resident/search.php">Advanced Search</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/resident_system/modules/house/index.php">Housing</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/resident_system/modules/family/index.php">Families</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="communityDropdown" role="button" data-bs-toggle="dropdown">Community</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/resident_system/modules/community/announcements/index.php">Announcements</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/community/events/index.php">Events</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/community/support/index.php">Social Support</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/requests/index.php">Resident Requests</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="docDropdown" role="button" data-bs-toggle="dropdown">Documents</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/resident_system/modules/documents/upload.php">Upload Document</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/documents/list.php">All Documents</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="idcardDropdown" role="button" data-bs-toggle="dropdown">ID Card</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/resident_system/modules/idcard/issue.php">Issue ID Card</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/idcard/renew.php">Renew ID Card</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="reportsDropdown" role="button" data-bs-toggle="dropdown">Reports</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/resident_system/modules/reports/index.php">Report Dashboard</a></li>
                        <li><a class="dropdown-item" href="/resident_system/modules/reports/export.php">Export Data</a></li>
                    </ul>
                </li>
                <!-- User Menu with Logout -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i> <?php echo $_SESSION['user_fullname'] ?? $_SESSION['username']; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="/resident_system/change-password.php">Change Password</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-danger" href="/resident_system/logout.php">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
<style>
    .dropdown-menu {
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .dropdown-item:hover {
        background: #f0f0f0;
    }

    @media (max-width: 768px) {
        .navbar-nav .dropdown-menu {
            background: #343a40;
        }

        .dropdown-item {
            color: white;
        }

        .dropdown-item:hover {
            background: #0d6efd;
        }
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
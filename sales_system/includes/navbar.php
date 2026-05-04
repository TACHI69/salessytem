        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <h1>SalesPro</h1>
                    <span>Management System</span>
                </div>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-section">Main</div>
                <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="customers.php" class="nav-item <?php echo $current_page == 'customers' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Customers</span>
                </a>
                <a href="sales.php" class="nav-item <?php echo $current_page == 'sales' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Sales</span>
                </a>
                
                <div class="nav-section">Management</div>
                <a href="inventory.php" class="nav-item <?php echo $current_page == 'inventory' ? 'active' : ''; ?>">
                    <i class="fas fa-boxes"></i>
                    <span>Inventory</span>
                </a>
                <a href="sales_report.php" class="nav-item <?php echo $current_page == 'sales_report' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Sales Report</span>
                </a>
                
                <div class="nav-section">System</div>
                <a href="settings.php" class="nav-item <?php echo $current_page == 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h2 class="page-title"><?php echo ucfirst($current_page); ?></h2>
                </div>
                <div class="topbar-right">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search..." id="globalSearch">
                    </div>
                    <div class="user-profile">
                        <div class="user-avatar">AD</div>
                        <span style="font-size: 14px; font-weight: 500;">Admin</span>
                    </div>
                </div>
            </header>
            
            <div class="content">
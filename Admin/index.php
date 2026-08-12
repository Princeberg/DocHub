<?php
// admin_dashboard.php

// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// if (!isset($_SESSION['user_id'])) {
//     header('Location: ../login.html');
//     exit;
// }

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/Stats.php';

$stats = getAdminDashboardStats($db);
$recentUsers = getAdminRecentUsers($db, 8);
$recentLogs = getAdminRecentLogs($db, 10);
$docTypes = getAdminDocumentTypes($db);
$userRoles = getAdminUserRoles($db);
$monthlyStats = getAdminMonthlyStats($db, 6);

$currentUser = 'Admin'; // Placeholder for the current user's name. You can replace this with actual user data from the session or database.
$currentPage = 'admin_dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Administration DocumentHub">
    <link rel="icon" type="image/png" href="../images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="../images/favicon.png">
    <title>Administration — DocHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/global.css">
    <link rel="stylesheet" href="../styles/dashboard.css">
</head>
<body>
    <div class="dashboard-shell">
        <?php include_once __DIR__ . '/NavBar.php'; ?>
        <main class="dashboard-main">

            <header class="dashboard-header">
                <div>
                    <h1>Tableau de bord administrateur</h1>
                    <p class="welcome-text">Bienvenue, <strong><?php echo htmlspecialchars($currentUser); ?></strong></p>
                </div>
                <div class="header-actions">
                    <button class="button button-dark" onclick="openAddUser()">
                        <svg viewBox="0 0 24 24" aria-hidden="true" width="18" height="18">
                            <path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <circle cx="8.5" cy="7" r="4" stroke="currentColor" stroke-width="2"/>
                            <path d="M19 8v6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M22 11h-6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        Ajouter un compte
                    </button>
                </div>
            </header>

            <!-- Stats Grid -->
            <section class="stats-grid">
                <article class="stat-card stat-documents">
                    <div class="stat-content">
                        <span class="stat-label">Total utilisateurs</span>
                        <span class="stat-value"><?php echo number_format($stats['total_users']); ?></span>
                        <span class="stat-label" style="font-size:0.7rem;color:var(--muted);margin-top:0.2rem;">+<?php echo $stats['users_7days']; ?> cette semaine</span>
                    </div>
                </article>

                <article class="stat-card stat-recent">
                    <div class="stat-content">
                        <span class="stat-label">Total documents</span>
                        <span class="stat-value"><?php echo number_format($stats['total_docs']); ?></span>
                        <span class="stat-label" style="font-size:0.7rem;color:var(--muted);margin-top:0.2rem;">+<?php echo $stats['docs_7days']; ?> cette semaine</span>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-content">
                        <span class="stat-label">Logs d'activité</span>
                        <span class="stat-value"><?php echo number_format($stats['total_logs']); ?></span>
                        <span class="stat-label" style="font-size:0.7rem;color:var(--muted);margin-top:0.2rem;"><?php echo $stats['logs_today']; ?> aujourd'hui</span>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-content">
                        <span class="stat-label">Types de documents</span>
                        <span class="stat-value"><?php echo number_format($stats['total_types']); ?></span>
                    </div>
                </article>
            </section>

            <!-- Graphique d'activité -->
            <section class="recent-docs" style="margin-bottom:2rem;">
                <div class="section-header">
                    <h2>Activité mensuelle</h2>
                    <span style="font-size:0.75rem;color:var(--muted);">6 derniers mois</span>
                </div>
                <div style="margin-top:1rem;height:150px;display:flex;align-items:flex-end;">
                    <?php if (!empty($monthlyStats)): ?>
                        <div style="display:flex;align-items:flex-end;gap:1rem;width:100%;height:100%;justify-content:space-around;">
                            <?php 
                            $maxValue = max(array_column($monthlyStats, 'total_activities'));
                            foreach ($monthlyStats as $month): 
                                $percentage = $maxValue > 0 ? ($month['total_activities'] / $maxValue) * 100 : 0;
                            ?>
                                <div style="display:flex;flex-direction:column;align-items:center;flex:1;height:100%;justify-content:flex-end;">
                                    <div style="width:100%;max-width:40px;min-height:15px;background:#4f6ef7;border-radius:4px 4px 0 0;height:<?php echo max(10, $percentage); ?>%;display:flex;align-items:flex-start;justify-content:center;position:relative;">
                                        <span style="font-size:0.6rem;color:#4f6ef7;font-weight:600;margin-top:-1.2rem;"><?php echo $month['total_activities']; ?></span>
                                    </div>
                                    <span style="font-size:0.6rem;color:var(--muted);margin-top:0.3rem;"><?php echo date('M Y', strtotime($month['month'] . '-01')); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="width:100%;text-align:center;color:var(--muted);padding:2rem 0;">Aucune donnée disponible</div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Section Utilisateurs -->
            <section class="recent-docs" style="margin-bottom:2rem;">
                <div class="section-header">
                    <h2> Utilisateurs récents</h2>
                    <a href="admin_users.php" class="view-all">
                        Voir tous
                        <svg viewBox="0 0 24 24" width="16" height="16">
                            <path d="M5 12h13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </a>
                </div>
                <div class="docs-table-wrap">
                    <table class="docs-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Inscription</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentUsers)): ?>
                                <tr><td colspan="6" class="empty-state"><span>Aucun utilisateur</span></td></tr>
                            <?php else: ?>
                                <?php foreach ($recentUsers as $user): ?>
                                    <tr>
                                        <td>#<?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['fname'] . ' ' . $user['Iname']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span style="display:inline-block;padding:0.15rem 0.6rem;border-radius:12px;font-size:0.7rem;font-weight:500;background:<?php echo ($user['role_name'] ?? 'user') === 'admin' ? '#fef3c7' : '#e0e7ff'; ?>;color:<?php echo ($user['role_name'] ?? 'user') === 'admin' ? '#d97706' : '#4f46e5'; ?>;">
                                                <?php echo htmlspecialchars($user['role_name'] ?? 'Utilisateur'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($user['cdate'])); ?></td>
                                        <td class="text-center">
                                            <button onclick="editUser(<?php echo $user['id']; ?>)" style="background:none;border:none;cursor:pointer;color:var(--muted);padding:4px;">
                                                <svg viewBox="0 0 24 24" width="16" height="16">
                                                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="1.5"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.5"/>
                                                </svg>
                                            </button>
                                            <button onclick="deleteUser(<?php echo $user['id']; ?>)" style="background:none;border:none;cursor:pointer;color:var(--muted);padding:4px;">
                                                <svg viewBox="0 0 24 24" width="16" height="16">
                                                    <path d="M3 6h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                                    <path d="M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.5"/>
                                                    <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6" stroke="currentColor" stroke-width="1.5"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Section Types de documents -->
            <section class="recent-docs" style="margin-bottom:2rem;">
                <div class="section-header">
                    <h2> Types de documents</h2>
                    <a href="admin_types.php" class="view-all">
                        Gérer
                        <svg viewBox="0 0 24 24" width="16" height="16">
                            <path d="M5 12h13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </a>
                </div>
                <div class="docs-table-wrap">
                    <table class="docs-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Description</th>
                                <th>Documents</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($docTypes)): ?>
                                <tr><td colspan="5" class="empty-state"><span>Aucun type</span></td></tr>
                            <?php else: ?>
                                <?php foreach ($docTypes as $type): ?>
                                    <tr>
                                        <td>#<?php echo $type['id']; ?></td>
                                        <td><?php echo htmlspecialchars($type['name']); ?></td>
                                        <td><?php echo htmlspecialchars($type['descr'] ?? ''); ?></td>
                                        <td>
                                            <span style="display:inline-block;background:#f3f4f6;padding:0.1rem 0.6rem;border-radius:12px;font-size:0.75rem;font-weight:500;color:#4b5563;">
                                                <?php echo $type['doc_count']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button onclick="editType(<?php echo $type['id']; ?>)" style="background:none;border:none;cursor:pointer;color:var(--muted);padding:4px;">
                                                <svg viewBox="0 0 24 24" width="16" height="16">
                                                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="1.5"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.5"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Section Logs -->
            <section class="recent-docs">
                <div class="section-header">
                    <h2> Activités récentes</h2>
                    <a href="admin_logs.php" class="view-all">
                        Voir tout
                        <svg viewBox="0 0 24 24" width="16" height="16">
                            <path d="M5 12h13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </a>
                </div>
                <div class="docs-table-wrap">
                    <table class="docs-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Utilisateur</th>
                                <th>Action</th>
                                <th>Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLogs)): ?>
                                <tr><td colspan="4" class="empty-state"><span>Aucune activité</span></td></tr>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($log['ts'])); ?></td>
                                        <td><?php echo htmlspecialchars($log['fname'] . ' ' . $log['Iname']); ?></td>
                                        <td>
                                            <span style="display:inline-block;padding:0.15rem 0.6rem;border-radius:12px;font-size:0.7rem;font-weight:500;background:<?php echo ($log['stat_name'] ?? '') === 'view' ? '#e0e7ff' : '#d1fae5'; ?>;color:<?php echo ($log['stat_name'] ?? '') === 'view' ? '#4f46e5' : '#059669'; ?>;">
                                                <?php echo htmlspecialchars($log['stat_name'] ?? 'Action'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($log['doc_title'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </div>

    <script src="../scripts/admin.js"></script>
</body>
</html>
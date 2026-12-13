
<?php

$role = $_SESSION["role"];
$base = "/ats_resume_screening";

$unread_notifications = 0;

if ($role === "candidate" && isset($conn)) {

    $notificationStmt = $conn->prepare(
        "SELECT COUNT(*)
         FROM notifications
         WHERE user_id = ? AND is_read = 0"
    );

    $notificationStmt->execute([
        $_SESSION["user_id"]
    ]);

    $unread_notifications = (int)$notificationStmt->fetchColumn();
}

?>

<!-- SIDEBAR TOGGLE BUTTON -->
<button
    type="button"
    class="sidebar-toggle"
    id="sidebarToggle"
    aria-label="Toggle sidebar"
    aria-expanded="true"
>
    ☰
</button>

<!-- SIDEBAR -->
<aside class="sidebar" id="mainSidebar">

    <h2>ATS System</h2>

    <p class="user-info">
        <?= htmlspecialchars($_SESSION["name"]) ?>
    </p>

    <p class="role-label">
        <?= htmlspecialchars(ucfirst($role)) ?>
    </p>

    <nav>

        <?php if ($role === "candidate"): ?>

            <a href="<?= $base ?>/candidate/dashboard.php">Dashboard</a>
            <a href="<?= $base ?>/candidate/profile.php">My Profile</a>
            <a href="<?= $base ?>/candidate/change_password.php">Change Password</a>

            <a href="<?= $base ?>/candidate/notifications.php">
                My Notifications

                <?php if ($unread_notifications > 0): ?>
                    <span style="background:#dc3545;color:white;padding:3px 8px;border-radius:12px;font-size:12px;margin-left:5px;">
                        <?= $unread_notifications ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="<?= $base ?>/candidate/jobs.php">Available Jobs</a>
            <a href="<?= $base ?>/candidate/my_applications.php">My Applications</a>
            <a href="<?= $base ?>/candidate/upload_resume.php">Upload Resume</a>
            <a href="<?= $base ?>/candidate/my_resumes.php">My Resumes</a>

        <?php elseif ($role === "recruiter"): ?>

            <a href="<?= $base ?>/recruiter/dashboard.php">Dashboard</a>
            <a href="<?= $base ?>/recruiter/add_job.php">Post New Job</a>
            <a href="<?= $base ?>/recruiter/profile.php">My Profile</a>
            <a href="<?= $base ?>/recruiter/change_password.php">Change Password</a>
            <a href="<?= $base ?>/recruiter/manage_jobs.php">Manage Jobs</a>
            <a href="<?= $base ?>/recruiter/view_applications.php">View Applications</a>
            <a href="<?= $base ?>/recruiter/candidate_ranking.php">Candidate Ranking</a>
            <a href="<?= $base ?>/recruiter/automatic_shortlist.php">Automatic Shortlisting</a>

        <?php elseif ($role === "admin"): ?>

            <a href="<?= $base ?>/admin/dashboard.php">Dashboard</a>
            <a href="<?= $base ?>/admin/users.php">Manage Users</a>
            <a href="<?= $base ?>/admin/jobs.php">Manage Jobs</a>
            <a href="<?= $base ?>/admin/applications.php">Manage Applications</a>

        <?php endif; ?>

    </nav>

    <form action="<?= $base ?>/logout.php" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
        >

        <button type="submit" class="logout-btn">
            Logout
        </button>

    </form>

</aside>

<!-- SIDEBAR JAVASCRIPT -->
<script>

document.addEventListener("DOMContentLoaded", function () {

    const toggleButton = document.getElementById("sidebarToggle");

    if (!toggleButton) {
        return;
    }

    const body = document.body;

    function updateSidebar() {

        const isMobile = window.innerWidth <= 700;

        if (isMobile) {
            body.classList.remove("sidebar-collapsed");
            toggleButton.setAttribute(
                "aria-expanded",
                body.classList.contains("sidebar-open") ? "true" : "false"
            );
        } else {
            body.classList.remove("sidebar-open");
            toggleButton.setAttribute(
                "aria-expanded",
                body.classList.contains("sidebar-collapsed") ? "false" : "true"
            );
        }
    }

    toggleButton.addEventListener("click", function () {

        if (window.innerWidth <= 700) {

            body.classList.toggle("sidebar-open");

        } else {

            body.classList.toggle("sidebar-collapsed");

        }

        updateSidebar();
    });

    document.addEventListener("click", function (event) {

        if (
            window.innerWidth <= 700 &&
            body.classList.contains("sidebar-open") &&
            !event.target.closest("#mainSidebar") &&
            !event.target.closest("#sidebarToggle")
        ) {
            body.classList.remove("sidebar-open");
            updateSidebar();
        }

    });

    window.addEventListener("resize", updateSidebar);

    updateSidebar();

});

</script>

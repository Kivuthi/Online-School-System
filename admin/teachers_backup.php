<?php

session_start();
require_once "../includes/config.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

$message = "";
$message_type = "";


/*
|--------------------------------------------------------------------------
| CREATE TEACHER
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_teacher"])) {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if (
        $full_name === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {

        $message = "Please complete all required fields.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        $check = $pdo->prepare("
            SELECT id
            FROM users
            WHERE email = ?
        ");

        $check->execute([$email]);

        if ($check->fetch()) {

            $message = "An account with this email already exists.";
            $message_type = "error";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                INSERT INTO users
                (
                    full_name,
                    email,
                    student_number,
                    password,
                    role,
                    status
                )
                VALUES
                (?, ?, NULL, ?, 'teacher', 'active')
            ");

            $stmt->execute([
                $full_name,
                $email,
                $hashed_password
            ]);

            $message = "Teacher account created successfully.";
            $message_type = "success";
        }
    }
}


/*
|--------------------------------------------------------------------------
| CHANGE TEACHER STATUS
|--------------------------------------------------------------------------
*/

if (isset($_GET["toggle"])) {

    $teacher_id = (int)$_GET["toggle"];

    $stmt = $pdo->prepare("
        SELECT status
        FROM users
        WHERE id = ?
        AND role = 'teacher'
    ");

    $stmt->execute([$teacher_id]);

    $teacher = $stmt->fetch();

    if ($teacher) {

        $new_status =
            $teacher["status"] === "active"
                ? "inactive"
                : "active";

        $update = $pdo->prepare("
            UPDATE users
            SET status = ?
            WHERE id = ?
            AND role = 'teacher'
        ");

        $update->execute([
            $new_status,
            $teacher_id
        ]);

        header("Location: teachers.php");
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| GET TEACHERS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        id,
        full_name,
        email,
        status,
        created_at

    FROM users

    WHERE role = 'teacher'

    ORDER BY created_at DESC
");

$teachers = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Teachers | ExamPortal</title>

    <link
        rel="stylesheet"
        href="../CSS/admin-dashboard.css"
    >

    <link
        rel="stylesheet"
        href="../CSS/admin-pages.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

</head>

<body>

<div class="dashboard-layout">


    <!-- SIDEBAR -->

    <aside class="sidebar" id="sidebar">


        <div class="sidebar-logo">

            <div class="logo-icon">

                <i class="fa-solid fa-graduation-cap"></i>

            </div>

            <div>

                <h2>ExamPortal</h2>

                <span>Administrator</span>

            </div>

        </div>


        <nav class="sidebar-menu">

            <p class="menu-heading">OVERVIEW</p>

            <a href="dashboard.php" class="menu-item">

                <i class="fa-solid fa-table-columns"></i>

                <span>Dashboard</span>

            </a>


            <p class="menu-heading">
                USER MANAGEMENT
            </p>


            <a href="students.php" class="menu-item">

                <i class="fa-solid fa-user-graduate"></i>

                <span>Students</span>

            </a>


            <a
                href="teachers.php"
                class="menu-item active"
            >

                <i class="fa-solid fa-chalkboard-user"></i>

                <span>Teachers</span>

            </a>


            <p class="menu-heading">
                EXAM MANAGEMENT
            </p>


            <a href="subjects.php" class="menu-item">

                <i class="fa-solid fa-book"></i>

                <span>Subjects</span>

            </a>


            <a href="exams.php" class="menu-item">

                <i class="fa-solid fa-file-pen"></i>

                <span>Examinations</span>

            </a>


            <a href="questions.php" class="menu-item">

                <i class="fa-solid fa-circle-question"></i>

                <span>Question Bank</span>

            </a>


            <p class="menu-heading">
                REPORTS
            </p>


            <a href="results.php" class="menu-item">

                <i class="fa-solid fa-chart-column"></i>

                <span>Results</span>

            </a>


            <a href="reports.php" class="menu-item">

                <i class="fa-solid fa-chart-line"></i>

                <span>Reports</span>

            </a>

        </nav>


        <div class="sidebar-bottom">

            <a
                href="../logout.php"
                class="menu-item logout"
            >

                <i class="fa-solid fa-arrow-right-from-bracket"></i>

                <span>Logout</span>

            </a>

        </div>


    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">


        <header class="topbar">

            <div class="topbar-left">

                <button
                    class="menu-button"
                    id="menuButton"
                >

                    <i class="fa-solid fa-bars"></i>

                </button>

                <div>

                    <h1>Teacher Management</h1>

                    <p>
                        Create and manage teacher accounts
                    </p>

                </div>

            </div>


            <div class="admin-profile">

                <div class="admin-avatar">

                    <?= strtoupper(
                        substr($_SESSION["full_name"], 0, 1)
                    ) ?>

                </div>

                <div>

                    <strong>

                        <?= htmlspecialchars(
                            $_SESSION["full_name"]
                        ) ?>

                    </strong>

                    <span>Administrator</span>

                </div>

            </div>

        </header>


        <section class="dashboard-content">


            <div class="page-heading">

                <div>

                    <h2>Teachers</h2>

                    <p>
                        Manage teaching staff and system access.
                    </p>

                </div>


                <button
                    class="primary-button"
                    onclick="openTeacherModal()"
                >

                    <i class="fa-solid fa-user-plus"></i>

                    Add Teacher

                </button>

            </div>


            <?php if ($message): ?>

                <div class="page-alert <?= htmlspecialchars($message_type) ?>">

                    <?= htmlspecialchars($message) ?>

                </div>

            <?php endif; ?>


            <div class="table-card">


                <div class="table-header">

                    <div>

                        <h3>Teaching Staff</h3>

                        <p>

                            <?= count($teachers) ?>

                            teacher<?= count($teachers) === 1 ? "" : "s" ?>

                            registered

                        </p>

                    </div>


                    <div class="search-box">

                        <i class="fa-solid fa-magnifying-glass"></i>

                        <input
                            type="text"
                            id="teacherSearch"
                            placeholder="Search teachers..."
                            onkeyup="searchTeachers()"
                        >

                    </div>

                </div>


                <?php if (empty($teachers)): ?>


                    <div class="large-empty-state">

                        <div class="empty-circle">

                            <i class="fa-solid fa-chalkboard-user"></i>

                        </div>

                        <h3>No teachers registered</h3>

                        <p>
                            Create your first teacher account
                            to begin managing examinations.
                        </p>

                        <button
                            class="primary-button"
                            onclick="openTeacherModal()"
                        >

                            <i class="fa-solid fa-user-plus"></i>

                            Add First Teacher

                        </button>

                    </div>


                <?php else: ?>


                    <div class="table-responsive">

                        <table id="teachersTable">

                            <thead>

                            <tr>

                                <th>Teacher</th>

                                <th>Email</th>

                                <th>Status</th>

                                <th>Created</th>

                                <th>Actions</th>

                            </tr>

                            </thead>


                            <tbody>


                            <?php foreach ($teachers as $teacher): ?>


                                <tr>

                                    <td>

                                        <div class="subject-name">

                                            <div class="table-icon">

                                                <?= strtoupper(
                                                    substr(
                                                        $teacher["full_name"],
                                                        0,
                                                        1
                                                    )
                                                ) ?>

                                            </div>

                                            <strong>

                                                <?= htmlspecialchars(
                                                    $teacher["full_name"]
                                                ) ?>

                                            </strong>

                                        </div>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $teacher["email"]
                                        ) ?>

                                    </td>


                                    <td>

                                        <span
                                            class="teacher-status <?= htmlspecialchars(
                                                $teacher["status"]
                                            ) ?>"
                                        >

                                            <?= htmlspecialchars(
                                                ucfirst(
                                                    $teacher["status"]
                                                )
                                            ) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= date(
                                            "d M Y",
                                            strtotime(
                                                $teacher["created_at"]
                                            )
                                        ) ?>

                                    </td>


                                    <td>

                                        <a
                                            href="teachers.php?toggle=<?= (int)$teacher["id"] ?>"
                                            class="status-button"
                                            onclick="return confirm('Change this teacher account status?');"
                                        >

                                            <?php if (
                                                $teacher["status"] === "active"
                                            ): ?>

                                                <i class="fa-solid fa-user-lock"></i>

                                            <?php else: ?>

                                                <i class="fa-solid fa-user-check"></i>

                                            <?php endif; ?>

                                        </a>

                                    </td>

                                </tr>


                            <?php endforeach; ?>


                            </tbody>

                        </table>

                    </div>


                <?php endif; ?>


            </div>


        </section>

    </main>

</div>


<!-- ADD TEACHER MODAL -->

<div
    class="modal-overlay"
    id="teacherModal"
>

    <div class="modal-box">


        <div class="modal-header">

            <div>

                <h3>Add New Teacher</h3>

                <p>
                    Create login credentials for a teacher.
                </p>

            </div>

            <button
                class="close-modal"
                type="button"
                onclick="closeTeacherModal()"
            >

                <i class="fa-solid fa-xmark"></i>

            </button>

        </div>


        <form method="POST">

            <div class="modal-body">


                <div class="page-form-group">

                    <label>Full Name</label>

                    <input
                        type="text"
                        name="full_name"
                        placeholder="Teacher's full name"
                        required
                    >

                </div>


                <div class="page-form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="teacher@school.com"
                        required
                    >

                </div>


                <div class="page-form-group">

                    <label>Password</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        required
                    >

                </div>


                <div class="page-form-group">

                    <label>Confirm Password</label>

                    <input
                        type="password"
                        name="confirm_password"
                        placeholder="Enter password again"
                        required
                    >

                </div>


            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="secondary-button"
                    onclick="closeTeacherModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    name="add_teacher"
                    class="primary-button"
                >

                    <i class="fa-solid fa-user-plus"></i>

                    Create Teacher

                </button>

            </div>

        </form>

    </div>

</div>


<script>

const teacherModal =
    document.getElementById("teacherModal");


function openTeacherModal() {

    teacherModal.classList.add("show");

}


function closeTeacherModal() {

    teacherModal.classList.remove("show");

}


window.addEventListener("click", function(event) {

    if (event.target === teacherModal) {

        closeTeacherModal();

    }

});


const menuButton =
    document.getElementById("menuButton");

const sidebar =
    document.getElementById("sidebar");


menuButton.addEventListener("click", function() {

    sidebar.classList.toggle("show");

});


function searchTeachers() {

    const filter =
        document
            .getElementById("teacherSearch")
            .value
            .toLowerCase();

    const table =
        document.getElementById("teachersTable");

    if (!table) {
        return;
    }

    const rows =
        table
            .getElementsByTagName("tbody")[0]
            .getElementsByTagName("tr");


    for (let i = 0; i < rows.length; i++) {

        const text =
            rows[i].innerText.toLowerCase();

        rows[i].style.display =
            text.includes(filter)
                ? ""
                : "none";
    }

}

</script>


<?php if (
    isset($_GET["action"]) &&
    $_GET["action"] === "add"
): ?>

<script>

openTeacherModal();

</script>

<?php endif; ?>


</body>
</html>
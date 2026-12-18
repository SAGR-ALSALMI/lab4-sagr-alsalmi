<?php

// الاتصال بقاعدة البيانات
require_once "db.php";

$error = "";

// التحقق من الضغط على زر الإضافة
if (isset($_POST['add_student'])) {

    // استقبال البيانات
    $name = trim($_POST['stu_name']);
    $status = $_POST['stu_status'];

    // التحقق من الصورة
    if (
        isset($_FILES['stu_image']) &&
        $_FILES['stu_image']['error'] === UPLOAD_ERR_OK
    ) {

        $file = $_FILES['stu_image'];

        // التحقق من نوع الصورة
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (
            $name !== '' &&
            in_array($status, ['ناجح', 'راسب'], true) &&
            isset($allowed[$mime]) &&
            $file['size'] <= 2 * 1024 * 1024
        ) {

            // إنشاء اسم للصورة
            $imageName = bin2hex(random_bytes(16))
                       . '.' . $allowed[$mime];

            $imagePath = "uploads/" . $imageName;

            // نقل الصورة إلى مجلد uploads
            if (
                move_uploaded_file(
                    $file['tmp_name'],
                    __DIR__. "/" . $imagePath
                )
            ) {

                // إدخال بيانات الطالب في قاعدة البيانات
                $sql = "INSERT INTO students
                (stu_image, stu_name, stu_status)
                VALUES (?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->bind_param(
                    "sss",
                    $imagePath,
                    $name,
                    $status
                );

                if ($stmt->execute()) {

                    // إعادة تحميل الصفحة
                    header("Location: index.php");
                    exit;

                } else {

                    unlink(__DIR__. "/" . $imagePath);
                    $error = "حدث خطأ أثناء حفظ البيانات.";

                }

                $stmt->close();

            } else {

                $error = "تعذر رفع الصورة.";

            }

        } else {

            $error = "تحقق من البيانات ونوع الصورة وحجمها.";

        }

    } else {

        $error = "يرجى اختيار صورة للطالب.";

    }

}

// جلب بيانات الطلاب من قاعدة البيانات
$sql = "SELECT * FROM students ORDER BY id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <title>نظام إدارة الطلاب</title>
    <link rel="stylesheet" href="style.css">

</head>

<body>

    <h1>نظام إدارة الطلاب</h1>

    <h2>إضافة طالب جديد</h2>

    <?php if ($error != ""): ?>

        <p style="color:red">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <!-- نموذج إضافة الطالب -->
    <div class="form-container">
        <form method="POST" enctype="multipart/form-data">

            <label>صورة الطالب:</label>

            <input
                type="file"
                name="stu_image"
                accept="image/jpeg,image/png,image/webp"
                required
            >

            <br><br>

            <label>اسم الطالب:</label>

            <input
                type="text"
                name="stu_name"
                required
            >

            <br><br>

            <label>حالة الطالب:</label>

            <select name="stu_status">

                <option value="ناجح">ناجح</option>

                <option value="راسب">راسب</option>

            </select>

            <br><br>

            <button type="submit" name="add_student">
                إضافة الطالب
            </button>

        </form>
    </div>

    <hr>

    <h2>قائمة الطلاب</h2>

    <!-- عرض حاويات الطلاب -->
    <div class="students-container">

        <?php while ($student = $result->fetch_assoc()): ?>

            <div class="student-card">

                <img
                    src="<?= htmlspecialchars($student['stu_image']) ?>"
                    alt="صورة الطالب"
                >

                <h3>
                    <?= htmlspecialchars($student['stu_name']) ?>
                </h3>

                <p class="<?= $student['stu_status'] == 'ناجح' ? 'success' : 'fail' ?>">

                    حالة الطالب:

                    <?= htmlspecialchars($student['stu_status']) ?>

                </p>

            </div>

        
        <hr>

        <?php endwhile; ?>

    </div>

</body>

</html>
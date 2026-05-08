<?php
/**
 * اسم الطالب: باسل زاهر الفرا
 * الرقم الجامعي: 120221083
 */

session_start();

// إعادة تعيين الجلسة
if (isset($_GET['reset'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// قائمة التصنيفات المسموحة
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// كتب افتراضية
if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        [
            "id" => 1,
            "title" => "القطوف الندية",
            "author" => "حسان بن محمد تايه",
            "genre" => "Non-Fiction",
            "year" => 2016,
            "pages" => 160
        ],
        [
            "id" => 2,
            "title" => "آلة الزمن",
            "author" => "هربرت جورج ويلز",
            "genre" => "Fiction",
            "year" => 1895,
            "pages" => 128
        ],
        [
            "id" => 3,
            "title" => "الثورة الصناعية الرابعة",
            "author" => "كلاوس شواب",
            "genre" => "Technology",
            "year" => 2016,
            "pages" => 250
        ]
    ];
}

$books = &$_SESSION['books'];
$errors = [];
$submitted = [];

// وضع التعديل
$edit_mode = false;
$edit_book = null;
if (isset($_GET['edit_id'])) {
    foreach ($books as $book) {
        if ($book['id'] == $_GET['edit_id']) {
            $edit_mode = true;
            $edit_book = $book;
            $submitted = $book;
            break;
        }
    }
}

// معالجة الحذف
if (isset($_POST['delete_id'])) {
    $id = $_POST['delete_id'];
    foreach ($books as $i => $book) {
        if ($book['id'] == $id) {
            unset($books[$i]);
        }
    }
    $_SESSION['books'] = array_values($books);
    $_SESSION['msg'] = "تم حذف الكتاب.";
    header("Location: index.php");
    exit();
}

// معالجة النموذج (إضافة / تعديل)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save'])) {
    $title  = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $genre  = $_POST['genre'] ?? '';
    $year   = $_POST['year'] ?? '';
    $pages  = $_POST['pages'] ?? '';

    $submitted = [
        'title' => htmlspecialchars($title),
        'author' => htmlspecialchars($author),
        'genre' => $genre,
        'year' => $year,
        'pages' => $pages
    ];

    // التحقق من صحة البيانات
    if ($title == '' || mb_strlen($title) < 3 || mb_strlen($title) > 120) {
        $errors['title'] = "العنوان مطلوب (3-120 حرف).";
    }

    // فحص المؤلف (يعمل مع العربي والإنجليزي)
    if ($author == '') {
        $errors['author'] = "المؤلف مطلوب.";
    } else {
        $author_parts = explode(' ', $author);
        $author_parts = array_filter($author_parts, function($part) {
            return $part !== '';
        });
        if (count($author_parts) < 2) {
            $errors['author'] = "يجب إدخال الاسم الأول والأخير (كلمتين على الأقل).";
        }
    }

    if (!in_array($genre, $genres)) {
        $errors['genre'] = "اختر تصنيفاً صحيحاً.";
    }
    if (!ctype_digit(strval($year)) || strlen($year) != 4 || (int)$year < 1000 || (int)$year > date("Y")) {
        $errors['year'] = "السنة يجب أن تكون بين 1000 و " . date("Y") . ".";
    }
    if (!ctype_digit(strval($pages)) || (int)$pages <= 0) {
        $errors['pages'] = "الصفحات يجب أن تكون رقماً موجباً.";
    }

    if (empty($errors)) {
        if (isset($_POST['edit_id']) && $_POST['edit_id'] != '') {
            // تعديل كتاب موجود
            $editId = $_POST['edit_id'];
            $position = -1;
            foreach ($books as $i => $book) {
                if ($book['id'] == $editId) {
                    $position = $i;
                    break;
                }
            }
            if ($position >= 0) {
                $books[$position]['title'] = htmlspecialchars($title);
                $books[$position]['author'] = htmlspecialchars($author);
                $books[$position]['genre'] = $genre;
                $books[$position]['year'] = (int)$year;
                $books[$position]['pages'] = (int)$pages;
            }
            $_SESSION['msg'] = "تم تحديث الكتاب.";
        } else {
            // إضافة جديد
            $max = 0;
            foreach ($books as $b) {
                if ($b['id'] > $max) $max = $b['id'];
            }
            $books[] = [
                "id" => $max + 1,
                "title" => htmlspecialchars($title),
                "author" => htmlspecialchars($author),
                "genre" => $genre,
                "year" => (int)$year,
                "pages" => (int)$pages
            ];
            $_SESSION['msg'] = "تمت إضافة الكتاب.";
        }
        header("Location: index.php");
        exit();
    }
}

$message = '';
if (isset($_SESSION['msg'])) {
    $message = $_SESSION['msg'];
    unset($_SESSION['msg']);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مكتبة باسل</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">
    <!-- رأس الصفحة بتصميم داكن ونص ذهبي -->
    <div class="bg-dark text-warning p-4 rounded-3 mb-4 text-center">
        <h3>📚 مكتبة باسل 📚</h3>
        <p class="mb-0">باسل زاهر الفرا (120221083) | 
            <a href="?reset=1" class="text-warning fw-bold text-decoration-none">🔄 تحديث البيانات</a>
        </p>
    </div>

    <?php if ($message != ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        ✅ <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>⚠️ يرجى تصحيح الأخطاء التالية:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $err) echo "<li>$err</li>"; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- بطاقة الإضافة / التعديل -->
        <div class="col-md-4 mb-4">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-success">
                        <?php echo $edit_mode ? "✏️ تعديل كتاب" : "➕ إضافة كتاب جديد"; ?>
                    </h5>
                    <form method="POST">
                        <?php if ($edit_mode && isset($edit_book['id'])): ?>
                            <input type="hidden" name="edit_id" value="<?php echo $edit_book['id']; ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">العنوان</label>
                            <input type="text" name="title" 
                                   class="form-control <?php if(isset($errors['title'])) echo 'is-invalid'; ?>"
                                   value="<?php echo $submitted['title'] ?? ''; ?>" placeholder="عنوان الكتاب">
                            <?php if(isset($errors['title'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['title']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">المؤلف</label>
                            <input type="text" name="author" 
                                   class="form-control <?php if(isset($errors['author'])) echo 'is-invalid'; ?>"
                                   value="<?php echo $submitted['author'] ?? ''; ?>" placeholder="الاسم الأول والأخير">
                            <?php if(isset($errors['author'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['author']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">التصنيف</label>
                            <select name="genre" class="form-select <?php if(isset($errors['genre'])) echo 'is-invalid'; ?>">
                                <option value="">اختر...</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?php echo $g; ?>" 
                                        <?php if(isset($submitted['genre']) && $submitted['genre'] == $g) echo 'selected'; ?>>
                                        <?php echo $g; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if(isset($errors['genre'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['genre']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label fw-bold">السنة</label>
                                <input type="number" name="year" 
                                       class="form-control <?php if(isset($errors['year'])) echo 'is-invalid'; ?>"
                                       value="<?php echo $submitted['year'] ?? ''; ?>" placeholder="مثال: 2024">
                                <?php if(isset($errors['year'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['year']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col">
                                <label class="form-label fw-bold">الصفحات</label>
                                <input type="number" name="pages" 
                                       class="form-control <?php if(isset($errors['pages'])) echo 'is-invalid'; ?>"
                                       value="<?php echo $submitted['pages'] ?? ''; ?>" placeholder="مثال: 150">
                                <?php if(isset($errors['pages'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['pages']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="submit" name="save" class="btn btn-success w-100 fw-bold">
                            <?php echo $edit_mode ? "تحديث الآن" : "حفظ في المكتبة"; ?>
                        </button>
                        <?php if ($edit_mode): ?>
                            <a href="index.php" class="btn btn-outline-danger w-100 mt-2">إلغاء التعديل</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- جدول الكتب -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <table class="table table-dark table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الكتاب</th>
                                <th>المؤلف</th>
                                <th>التصنيف</th>
                                <th>السنة</th>
                                <th>الصفحات</th>
                                <th style="text-align:center;">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><span class="badge bg-info text-dark"><?php echo $book['genre']; ?></span></td>
                                <td><?php echo $book['year']; ?></td>
                                <td><?php echo $book['pages']; ?> ص</td>
                                <td class="text-center">
                                    <a href="?edit_id=<?php echo $book['id']; ?>" class="btn btn-sm btn-warning me-1">تعديل</a>
                                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-id="<?php echo $book['id']; ?>" 
                                            data-title="<?php echo htmlspecialchars($book['title']); ?>">
                                        حذف
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نافذة تأكيد الحذف -->
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">تأكيد الحذف</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        هل أنت متأكد من حذف كتاب <strong id="bookTitleInModal"></strong>؟
      </div>
      <div class="modal-footer">
        <form method="POST">
            <input type="hidden" name="delete_id" id="delete_id_input">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لا</button>
            <button type="submit" class="btn btn-danger">نعم</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
var deleteModal = document.getElementById('deleteModal');
deleteModal.addEventListener('show.bs.modal', function (event) {
    var btn = event.relatedTarget;
    document.getElementById('delete_id_input').value = btn.getAttribute('data-id');
    document.getElementById('bookTitleInModal').textContent = btn.getAttribute('data-title');
});
</script>
</body>
</html>
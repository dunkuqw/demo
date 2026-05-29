<?php
require 'app.php';

$p = $_GET['page'] ?? 'home';
$u = $_SESSION['user'] ?? null;
$admin = $_SESSION['admin'] ?? false;

if ($p == 'logout') {
    session_destroy();
    go('login');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $act = $_POST['act'] ?? '';

    if (!$pdo) {
        flash('Ошибка: нет подключения к базе данных');
        go($p);
    }

    try {
        if ($act == 'register') {
            $q = $pdo->prepare("SELECT id FROM users WHERE login = ?");
            $q->execute([$_POST['login']]);

            if ($q->fetch()) {
                flash('Такой логин уже занят');
                go('register');
            }

            $q = $pdo->prepare("INSERT INTO users (login, password_hash, full_name, phone, email) VALUES (?,?,?,?,?)");
            $q->execute([
                $_POST['login'],
                password_hash($_POST['password'], PASSWORD_DEFAULT),
                $_POST['full_name'],
                $_POST['phone'],
                $_POST['email']
            ]);

            flash('Регистрация прошла успешно! Теперь войдите.');
            go('login');
        }

        if ($act == 'login') {
            if ($_POST['login'] == 'Admin' && $_POST['password'] == 'KorokNET') {
                unset($_SESSION['user']);
                $_SESSION['admin'] = true;
                flash('Вход администратора выполнен');
                go('admin');
            }

            $q = $pdo->prepare("SELECT * FROM users WHERE login = ?");
            $q->execute([$_POST['login']]);
            $user = $q->fetch();

            if ($user && password_verify($_POST['password'], $user['password_hash'])) {
                unset($_SESSION['admin']);
                $_SESSION['user'] = $user;
                flash('Добро пожаловать!');
                go('applications');
            }

            flash('Ошибка: неверный логин или пароль!');
            go('login');
        }

        if ($act == 'create') {
            if (!$u) {
                flash('Сначала войдите в систему');
                go('login');
            }

            $q = $pdo->prepare("INSERT INTO applications (user_id, course_name, start_date, payment_method) VALUES (?,?,?,?)");
            $q->execute([
                $u['id'],
                $_POST['course_name'],
                $_POST['start_date'],
                $_POST['payment_method']
            ]);

            flash('Заявка успешно отправлена!');
            go('applications');
        }

        if ($act == 'status') {
            if (!$admin) {
                flash('Доступ только для администратора');
                go('login');
            }

            $q = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
            $q->execute([$_POST['status'], $_POST['id']]);

            flash('Статус заявки обновлен!');
            go('admin');
        }

        if ($act == 'review') {
            if (!$u) {
                flash('Сначала войдите в систему');
                go('login');
            }

            $q = $pdo->prepare("
                INSERT INTO reviews (application_id, user_id, review_text)
                VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE review_text = VALUES(review_text)
            ");
            $q->execute([$_POST['application_id'], $u['id'], $_POST['review_text']]);

            flash('Спасибо за ваш отзыв!');
            go('applications');
        }
    } catch (PDOException $e) {
        flash('Ошибка БД: ' . $e->getMessage());
        go($p);
    }
}

if (in_array($p, ['create', 'applications']) && !$u) {
    flash('Сначала войдите в систему');
    go('login');
}

if ($p == 'admin' && !$admin) {
    flash('Доступ только для администратора');
    go('login');
}

$msg = flash();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корочки.есть</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <div class="nav-container">
        <a href="?page=home" class="logo">🎓 Корочки.есть</a>
        <div class="menu">
            <?php if ($u): ?>
                <a href="?page=create">Оставить заявку</a>
                <a href="?page=applications">Мои заявки</a>
                <a href="?page=logout" class="btn-outline">Выход</a>
            <?php elseif (isset($_SESSION['admin'])): ?>
                <a href="?page=admin">Панель управления</a>
                <a href="?page=logout" class="btn-outline">Выход</a>
            <?php else: ?>
                <a href="?page=login">Вход</a>
                <a href="?page=register" class="btn-outline">Регистрация</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main>
    <?php if ($msg): ?>
        <div class="flash-msg"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <?php if ($p == 'home'): ?>
        <section class="card text-center">
            <h1>Добро пожаловать в «Корочки.есть»</h1>
            <p>Платформа для быстрой и удобной записи на курсы дополнительного профессионального образования.</p>
        </section>
        <section class="slider">
            <button class="prev">‹</button>
            <div class="slides">
                <img src="slide1.jpg" class="slide active">
                <img src="slide2.jpg" class="slide">
                <img src="slide3.jpg" class="slide">
            </div>
            <button class="next">›</button>
        </section>

    <?php elseif ($p == 'register'): ?>
        <section class="card form-card">
            <h2>Регистрация</h2>
            <form method="post">
                <input type="hidden" name="act" value="register">
                <input name="login" placeholder="Логин" required>
                <input name="password" type="password" placeholder="Пароль" required>
                <input name="full_name" placeholder="ФИО (Иванов И. И.)" required>
                <input name="phone" placeholder="Телефон" required>
                <input name="email" type="email" placeholder="Email" required>
                <button class="btn-primary">Зарегистрироваться</button>
            </form>
        </section>

    <?php elseif ($p == 'login'): ?>
        <section class="card form-card">
            <h2>Авторизация</h2>
            <form method="post">
                <input type="hidden" name="act" value="login">
                <input name="login" placeholder="Логин" required>
                <input name="password" type="password" placeholder="Пароль" required>
                <button class="btn-primary">Войти</button>
            </form>
        </section>

    <?php elseif ($p == 'create'): ?>
        <section class="card form-card">
            <h2>Новая заявка</h2>
            <form method="post">
                <input type="hidden" name="act" value="create">
                <select name="course_name">
                    <option>Основы веб-дизайна</option>
                    <option>Программирование на Python</option>
                    <option>Базы данных MySQL</option>
                </select>
                <input type="date" name="start_date" required>
                <select name="payment_method">
                    <option>Наличными в офисе</option>
                    <option>Переводом на карту</option>
                </select>
                <button class="btn-primary">Отправить заявку</button>
            </form>
        </section>

    <?php elseif ($p == 'applications'): ?>
        <section class="card wide-card">
            <h2>Мои заявки</h2>
            <table>
                <tr><th>Курс</th><th>Дата старта</th><th>Оплата</th><th>Статус</th><th>Ваш отзыв</th></tr>
                <?php 
                if ($pdo) {
                    $apps = $pdo->query("SELECT a.*, r.review_text FROM applications a LEFT JOIN reviews r ON a.id = r.application_id WHERE a.user_id={$u['id']} ORDER BY a.id DESC")->fetchAll();
                    foreach ($apps as $app): 
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($app['course_name']) ?></strong></td>
                        <td><?= date('d.m.Y', strtotime($app['start_date'])) ?></td>
                        <td><?= htmlspecialchars($app['payment_method']) ?></td>
                        <td><span class="badge status-<?= md5($app['status']) ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                        <td>
                            <?php if ($app['status'] == 'Обучение завершено'): ?>
                                <?= $app['review_text'] ? htmlspecialchars($app['review_text']) : "<form method='post' class='mini'><input type='hidden' name='act' value='review'><input type='hidden' name='application_id' value='{$app['id']}'><input name='review_text' placeholder='Напишите пару слов...' required><button>ОК</button></form>" ?>
                            <?php else: ?> <span class="text-muted">—</span> <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; } ?>
            </table>
        </section>

    <?php elseif ($p == 'admin'): ?>
        <section class="card wide-card">
            <h2>Управление заявками</h2>
            <form method="get" class="filter-form">
                <input type="hidden" name="page" value="admin">
                <select name="status">
                    <option value="">Все заявки</option>
                    <option <?= ($_GET['status']??'')=='Новая'?'selected':'' ?>>Новая</option>
                    <option <?= ($_GET['status']??'')=='Идет обучение'?'selected':'' ?>>Идет обучение</option>
                    <option <?= ($_GET['status']??'')=='Обучение завершено'?'selected':'' ?>>Обучение завершено</option>
                </select>
                <button class="btn-primary">Применить фильтр</button>
            </form>
            <table>
                <tr><th>Клиент</th><th>Курс</th><th>Статус</th><th>Действие</th></tr>
                <?php 
                if ($pdo) {
                    $st = $_GET['status'] ?? '';
                    $sql = "SELECT a.*, u.full_name FROM applications a JOIN users u ON u.id=a.user_id" . ($st ? " WHERE a.status='$st'" : "") . " ORDER BY a.id DESC";
                    $apps = $pdo->query($sql)->fetchAll();
                    foreach ($apps as $app): 
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($app['full_name']) ?></strong></td>
                        <td><?= htmlspecialchars($app['course_name']) ?></td>
                        <td><span class="badge status-<?= md5($app['status']) ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                        <td>
                            <form method="post" class="mini">
                                <input type="hidden" name="act" value="status">
                                <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                <select name="status">
                                    <option <?= $app['status']=='Новая'?'selected':'' ?>>Новая</option>
                                    <option <?= $app['status']=='Идет обучение'?'selected':'' ?>>Идет обучение</option>
                                    <option <?= $app['status']=='Обучение завершено'?'selected':'' ?>>Обучение завершено</option>
                                </select>
                                <button>✓</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; } ?>
            </table>
        </section>
    <?php endif; ?>
</main>
<script src="script.js"></script>
</body>
</html>
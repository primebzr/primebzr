<?php
require __DIR__ . '/../db.php';

$pageTitle = 'Forgot Password';
$pageFooterHtml = '<a href="' . e(base_url()) . '/dashboard/login" class="text-center new-account d-block mt-3">Wait, I remember my password...</a>';
include __DIR__ . '/layout-top.php';
?>
                <form class="form-signin" method="post" action="<?= e(base_url()) ?>/dashboard/login/loginfunction.php">
                    <h1 class="pb-simple-title">Forgot your password?</h1>
                    <p class="pb-simple-sub">Enter your email and we will send you a link to choose a new password.</p>
                    <input type="email" name="email" class="form-control mb-3" placeholder="Email" required autofocus>
                    <button class="btn btn-block mb-3 btn-dark" type="submit" name="forgot-password" value="1">Send reset link</button>
                </form>
<?php include __DIR__ . '/layout-bottom.php'; ?>

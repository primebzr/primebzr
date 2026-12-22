<?php
if (!headers_sent()) {
    http_response_code(404);
}
$page_title = 'Page not found | PrimeBzr';
include_once __DIR__ . '/header.php'; ?>

<style>
 
    .error-404-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 90vh;
        padding: 40px 20px;
        text-align: center;
        background: linear-gradient(to bottom right, #e0f0ff, #ffffff);
    }

    .error-404-container img {
        max-width: 320px;
        margin-bottom: 30px;
    }

    .error-404-container h1 {
        font-size: 80px;
        margin: 0;
        color: #007bff;
        font-weight: 800;
    }

    .error-404-container h2 {
        font-size: 28px;
        margin-top: 10px;
        color: #333;
    }

    .error-404-container p {
        font-size: 18px;
        margin: 15px 0 30px;
        color: #555;
    }

    .error-404-container a.btn-home {
        background-color: #007bff;
        color: #fff;
        padding: 12px 28px;
        font-size: 16px;
        border-radius: 10px;
        text-decoration: none;
        transition: background 0.3s ease;
        box-shadow: 0 4px 12px rgba(0, 123, 255, 0.2);
    }

    .error-404-container a.btn-home:hover {
        background-color: #0056b3;
    }

    @media (max-width: 600px) {
        .error-404-container h1 {
            font-size: 60px;
        }

        .error-404-container h2 {
            font-size: 22px;
        }

        .error-404-container p {
            font-size: 16px;
        }
    }
</style>

<div class="error-404-container">
     <h1>404</h1>
    <h2>Page Not Found</h2>
    <p>Oops! The page you're looking for doesn't exist or has been moved.<br>Let’s get you back to something awesome.</p>
    <a href="<?= e(base_url()) ?>" class="btn-home">← Go to Homepage</a>
</div>

<?php include __DIR__ . '/footer.php'; ?> 

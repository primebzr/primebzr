<?php
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
?>
        <?php if (!empty($pageFooterHtml)) { echo $pageFooterHtml; } ?>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
/* Send a form via AJAX and show the HTML answer above the form. */
function pbAjaxForm(formId, buttonId, url) {
    $('#' + buttonId).on('click', function (ev) {
        ev.preventDefault();
        var form = document.getElementById(formId);
        if (form.reportValidity && !form.reportValidity()) { return; }
        var btn = $(this).prop('disabled', true);
        $.ajax({ method: 'post', url: url, data: $(form).serialize(), dataType: 'html' })
            .done(function (html) { $('#messagedisplay').html(html); })
            .fail(function () { $('#messagedisplay').html('<p class="alert alert-danger">Request failed. Please reload the page and try again.</p>'); })
            .always(function () { btn.prop('disabled', false); });
    });
    $('#' + formId).on('submit', function (ev) { ev.preventDefault(); $('#' + buttonId).trigger('click'); });
}
<?php if (!empty($pageScript)) { echo $pageScript; } ?>
</script>
<script src="<?= e(main_url()) ?>/assets/js/pb-pwa.js?v=<?= (int) @filemtime(PB_ROOT . '/assets/js/pb-pwa.js') ?>" data-sw="<?= e($pbAppBase) ?>/sw.js" data-scope="<?= e($pbAppBase) ?>/" data-name="<?= e(setting('site_name')) ?>"></script>
</body>
</html>

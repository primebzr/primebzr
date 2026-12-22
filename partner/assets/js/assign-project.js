/* Assign-project page: fill vendor default URLs and copy share links. Needs jQuery and window.vendorUrlEndpoint. */
document.addEventListener('DOMContentLoaded', function () {
    var fields = ['successUrl', 'terminateUrl', 'quotafullUrl', 'securityTerminateUrl'];

    $("select[name='vendor_id']").on('change', function () {
        var vendorId = $(this).val();
        if (!vendorId) {
            fields.forEach(function (f) { $("input[name='" + f + "']").val(''); });
            return;
        }
        $.ajax({
            url: window.vendorUrlEndpoint,
            method: 'POST',
            dataType: 'json',
            data: { vendor_id: vendorId },
            success: function (data) {
                if (data.status === 'success') {
                    fields.forEach(function (f) { $("input[name='" + f + "']").val(data[f] || ''); });
                } else {
                    alert('Error: ' + data.message);
                }
            },
            error: function () {
                alert('Failed to fetch vendor details.');
            }
        });
    });

    $(document).on('click', '.copy-url', function () {
        var text = $(this).data('url');
        var done = function () { alert('Copied to clipboard: ' + text); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
            return;
        }
        var tmp = document.createElement('input');
        tmp.value = text;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        document.body.removeChild(tmp);
        done();
    });
});

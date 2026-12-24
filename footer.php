<?php
require_once PB_ROOT . '/includes/site-content.php';
$pbFooterCats = db_rows("SELECT category, COUNT(*) c FROM blogs WHERE status = 1 AND category <> '' AND (date = '' OR date <= ?) GROUP BY category ORDER BY c DESC LIMIT 6", 's', [date('Y-m-d')]);
$pbSocialLinks = array_filter([
    'linkedin-in' => setting('social_linkedin'), 'facebook-f' => setting('social_facebook'), 'instagram' => setting('social_instagram'),
    'twitter' => setting('social_twitter'), 'youtube' => setting('social_youtube'),
]);
$pbWa = preg_replace('/\D/', '', (string) setting('whatsapp_number'));
$pbMail = (string) setting('support_email');
$pbTel = (string) setting('support_phone');
$pbHours = (string) setting('business_hours', '');
$pbAddr = (string) setting('business_address', '');
$pbCompany = (string) setting('company_name', '') ?: (string) setting('site_name');
$pbU = main_url();
?>
           <?php if (!empty($page_checkout)): // Checkout pages: one small line instead of the big footer, WhatsApp button and phone tab bar. ?>
           <footer class="pb-checkout-foot">© <?= date('Y') ?> <?= e($pbCompany) ?> · <a href="<?= e($pbU) ?>/terms-and-conditions">Terms</a> · <a href="<?= e($pbU) ?>/contact">Help</a></footer>
           <?php else: ?>
           <footer id="footer" class="pb-foot">
                <div class="container">
                    <div class="pb-foot-cta">
                        <div>
                            <h2>Your next survey project, <span>without the spreadsheet chaos</span></h2>
                            <p>Free plan, no card. Set up in about 10 minutes.</p>
                        </div>
                        <div class="pb-foot-cta-btns">
                            <a href="<?= e($pbU) ?>/dashboard/register" class="pb-fbtn pb-fbtn-w"><i class="las la-rocket"></i> Start free</a>
                            <a href="<?= e($pbU) ?>/contact" class="pb-fbtn pb-fbtn-o"><i class="las la-comments"></i> Talk to us</a>
                        </div>
                    </div>

                    <div class="pb-foot-grid">
                        <div class="pb-foot-brand">
                            <a href="<?= e($pbU) ?>" class="pb-foot-logo"><img src="<?= e(storage_url($contact['footerlogo'] ?: $contact['headerlogo'])) ?>" alt="<?= e(setting('site_name')) ?> logo" loading="lazy"></a>
                            <p><?= e(setting('site_name')) ?> is the survey project and vendor management dashboard for panel companies, fieldwork teams and research agencies.</p>
                            <ul class="pb-foot-contact">
                                <?php if ($pbMail !== ''): ?><li><i class="las la-envelope"></i><a href="mailto:<?= e($pbMail) ?>"><?= e($pbMail) ?></a></li><?php endif; ?>
                                <?php if ($pbTel !== ''): ?><li><i class="las la-phone"></i><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $pbTel)) ?>"><?= e($pbTel) ?></a></li><?php endif; ?>
                                <?php if ($pbWa !== ''): ?><li><i class="lab la-whatsapp"></i><a href="https://wa.me/<?= e($pbWa) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a></li><?php endif; ?>
                                <?php if ($pbHours !== ''): ?><li><i class="las la-clock"></i><span><?= e($pbHours) ?></span></li><?php endif; ?>
                                <?php if ($pbAddr !== ''): ?><li><i class="las la-map-marker"></i><span><?= nl2br(e($pbAddr)) ?></span></li><?php endif; ?>
                            </ul>
                            <?php if ($pbSocialLinks): ?>
                            <div class="pb-foot-follow">
                                <b>Follow us</b>
                                <span>Product updates and practical survey-operations tips.</span>
                            </div>
                            <div class="pb-foot-social">
                                <?php $pbNames = ['linkedin-in' => 'LinkedIn', 'facebook-f' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X', 'youtube' => 'YouTube'];
                                foreach ($pbSocialLinks as $icon => $url):
                                    // Show the handle (e.g. @primebzr.in) when the link has one.
                                    $pbHandle = trim((string) parse_url($url, PHP_URL_PATH), '/');
                                    $pbHandle = $pbHandle !== '' && strpos($pbHandle, '/') === false ? '@' . ltrim($pbHandle, '@') : $pbNames[$icon]; ?>
                                    <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="pb-social-<?= e(strtok($icon, '-')) ?>" aria-label="<?= e($pbNames[$icon]) ?>: <?= e($pbHandle) ?>"><i class="lab la-<?= e($icon) ?>"></i><span><small><?= e($icon === 'instagram' ? 'Follow on Instagram' : $pbNames[$icon]) ?></small><?= e($pbHandle) ?></span></a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <nav class="pb-foot-col" aria-label="Product">
                            <h6>Product</h6>
                            <a href="<?= e($pbU) ?>/features">All features</a>
                            <?php foreach (array_slice(site_features(), 0, 4, true) as $pbSlug => $pbF): ?><a href="<?= e($pbU . '/features/' . $pbSlug) ?>"><?= e($pbF['name']) ?></a><?php endforeach; ?>
                            <a href="<?= e($pbU) ?>/how-it-works">How it works</a>
                            <a href="<?= e($pbU) ?>/pricing">Pricing</a>
                        </nav>
                        <nav class="pb-foot-col" aria-label="Solutions">
                            <h6>Solutions</h6>
                            <?php foreach (site_solutions() as $pbSlug => $pbS): ?><a href="<?= e($pbU . '/solutions/' . $pbSlug) ?>"><?= e($pbS['name']) ?></a><?php endforeach; ?>
                            <a href="<?= e($pbU) ?>/why-primebzr">vs Spreadsheets</a>
                        </nav>
                        <nav class="pb-foot-col" aria-label="Resources">
                            <h6>Resources</h6>
                            <a href="<?= e($pbU) ?>/blog">Guides &amp; blog</a>
                            <?php foreach (array_slice($pbFooterCats, 0, 3) as $pbCat): ?>
                                <a href="<?= e($pbU) ?>/blog/category/<?= e(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($pbCat['category'])), '-')) ?>"><?= e($pbCat['category']) ?></a>
                            <?php endforeach; ?>
                            <a href="<?= e($pbU) ?>/glossary">Glossary</a>
                            <a href="<?= e($pbU) ?>/faq">FAQ</a>
                        </nav>
                        <nav class="pb-foot-col" aria-label="Company">
                            <h6>Company</h6>
                            <a href="<?= e($pbU) ?>/about">About us</a>
                            <a href="<?= e($pbU) ?>/contact">Contact</a>
                            <a href="<?= e($pbU) ?>/security">Security</a>
                            <a href="<?= e($pbU) ?>/dashboard/login">Log in</a>
                            <a href="<?= e($pbU) ?>/dashboard/register" class="pb-foot-hi">Create free account <i class="las la-arrow-right"></i></a>
                        </nav>
                    </div>

                    <div class="pb-foot-bottom">
                        <div>© <?= date('Y') ?> <?= e($pbCompany) ?>. All rights reserved.</div>
                        <nav aria-label="Legal">
                            <a href="<?= e($pbU) ?>/terms-and-conditions">Terms</a>
                            <a href="<?= e($pbU) ?>/privacy-policy">Privacy</a>
                            <a href="<?= e($pbU) ?>/return-policy">Refunds</a>
                            <a href="<?= e($pbU) ?>/sitemap.xml">Sitemap</a>
                        </nav>
                    </div>
                </div>
            </footer>

            <?php if ($pbWa !== ''): ?>
            <a href="https://wa.me/<?= e($pbWa) ?>?text=<?= rawurlencode('Hi, I have a question about ' . setting('site_name') . '.') ?>" class="pb-wa-float" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
                <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><path fill="#fff" d="M16.04 3C9.04 3 3.35 8.68 3.35 15.68c0 2.24.59 4.43 1.7 6.36L3.25 28.6l6.73-1.76a12.66 12.66 0 0 0 6.06 1.54h.01c7 0 12.69-5.69 12.69-12.69 0-3.39-1.32-6.58-3.72-8.97A12.6 12.6 0 0 0 16.04 3Zm0 23.24h-.01c-1.9 0-3.75-.51-5.37-1.47l-.39-.23-4 1.05 1.07-3.9-.25-.4a10.5 10.5 0 0 1-1.62-5.61c0-5.82 4.74-10.55 10.57-10.55 2.82 0 5.47 1.1 7.46 3.1a10.48 10.48 0 0 1 3.09 7.46c0 5.82-4.74 10.55-10.55 10.55Zm5.79-7.9c-.32-.16-1.88-.93-2.17-1.03-.29-.11-.5-.16-.71.16-.21.32-.82 1.03-1 1.24-.19.21-.37.24-.69.08-.32-.16-1.34-.49-2.55-1.57-.94-.84-1.58-1.88-1.76-2.2-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.71-1.71-.98-2.35-.26-.62-.52-.53-.71-.54h-.61c-.21 0-.56.08-.85.4-.29.32-1.11 1.09-1.11 2.65s1.14 3.08 1.3 3.29c.16.21 2.24 3.42 5.43 4.8.76.33 1.35.52 1.81.67.76.24 1.45.21 2 .13.61-.09 1.88-.77 2.14-1.51.27-.74.27-1.38.19-1.51-.08-.13-.29-.21-.61-.37Z"/></svg>
                <span class="pb-wa-tip">Chat with us</span>
            </a>
            <?php endif; ?>

            <?php
            // Phone: app-style tab bar at the bottom (like the dashboard has).
            $pbHere = (string) strtok($_SERVER['REQUEST_URI'] ?? '', '?');
            $pbHerePath = (string) parse_url(main_url(), PHP_URL_PATH);
            $pbHere = '/' . trim(substr($pbHere, strlen($pbHerePath)), '/');
            $pbTabs = [
                ['Home', '/', 'la-home', $pbHere === '/'],
                ['Pricing', '/pricing', 'la-tag', $pbHere === '/pricing'],
                ['Guides', '/blog', 'la-book-open', strpos($pbHere, '/blog') === 0],
                ['Account', '/app', 'la-user-circle', false],
            ];
            ?>
            <nav class="pb-site-tabs" aria-label="App menu">
                <?php foreach ($pbTabs as $t): ?>
                <a href="<?= e(main_url() . $t[1]) ?>" class="<?= $t[3] ? 'active' : '' ?>"<?= $t[3] ? ' aria-current="page"' : '' ?>><i class="las <?= $t[2] ?>"></i><span><?= $t[0] ?></span></a>
                <?php endforeach; ?>
            </nav>
           <?php endif; ?>
        </div>

        <?php /* Only what the pages use: Bootstrap 5 (FAQ, dropdowns) and our own scripts. The old theme scripts (jQuery, Swiper, WOW...) are not loaded. */ ?>
        <script src="<?= e(base_url()) ?>/assets/libs/bootstrap/js/bootstrap.min.js"></script>
        <script src="<?= e(base_url()) ?>/assets/js/pb-site.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/pb-site.js') ?>"></script>
        <script src="<?= e(base_url()) ?>/assets/js/pb-loader.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/pb-loader.js') ?>" data-icon="<?= e(main_url()) ?>/assets/icons/icon-192.png" data-name="<?= e(setting('site_name')) ?>"></script>
        <?= function_exists('pb_festival_html') && empty($page_checkout) ? pb_festival_html('site') : '' ?>
        <script>/* Links and forms of this site open in the same tab (no pile of tabs); other sites still open in a new tab. Ctrl/Cmd/Shift-click still opens a new tab. */(function(){function same(u){try{return new URL(u,location.href).origin===location.origin;}catch(e){return false;}}document.addEventListener("click",function(e){var a=e.target&&e.target.closest?e.target.closest("a[target=_blank]"):null;if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.button!==0||a.hasAttribute("download")||!same(a.href)){return;}a.removeAttribute("target");},true);document.addEventListener("submit",function(e){var f=e.target,b=e.submitter;if(b&&b.getAttribute("formtarget")==="_blank"&&same(b.formAction||f.action)){b.removeAttribute("formtarget");}if(f.getAttribute("target")==="_blank"&&same(f.action)){f.removeAttribute("target");}},true);})();</script>
    </body>
</html>

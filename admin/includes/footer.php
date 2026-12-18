<?php
/**
 * RK ADMIN — CLOSING SHELL AND SCRIPTS
 * Chart.js is the only charting library in the admin; admin.js reads each
 * canvas's data-* attributes so no chart config lives inline.
 */
?>
        </main>

        <footer class="admin-footer">
            <p class="admin-footer__text">Clothing Store Admin &middot; UI preview</p>
            <p class="admin-footer__meta">Last synced just now</p>
        </footer>

    </div><!-- /.admin-main -->
</div><!-- /.admin-layout -->

<!-- Sign Out Confirmation Modal -->
<div class="admin-modal-overlay" id="adminLogoutModal" role="dialog" aria-modal="true" aria-labelledby="adminLogoutTitle" aria-hidden="true">
    <div class="admin-modal" style="max-width: 420px;">
        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h4 class="admin-modal__title" id="adminLogoutTitle">Confirm Sign Out</h4>
                <p class="admin-modal__subtitle">End your administrator session</p>
            </div>
            <button type="button" class="admin-modal__close" id="adminLogoutCloseBtn" aria-label="Close dialog">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="admin-modal__body" style="padding: 24px 20px 20px; text-align: center;">
            <div style="width: 52px; height: 52px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 14px; border: 4px solid #fef2f2;">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            </div>
            <h4 style="margin: 0 0 8px; font-size: 15px; font-weight: 600; color: var(--admin-text-primary, #0f172a); letter-spacing: -0.01em;">Are you sure you want to sign out?</h4>
            <p style="margin: 0; font-size: 13px; color: var(--admin-text-muted, #64748b); line-height: 1.55;">
                You will be signed out of the Clothing Store Admin panel. Make sure any active edits or changes have been saved before leaving.
            </p>
        </div>
        <div class="admin-modal__footer" style="justify-content: flex-end; gap: 10px;">
            <button type="button" class="admin-btn admin-btn--secondary" id="adminLogoutCancelBtn">
                Stay Signed In
            </button>
            <a href="logout" class="admin-btn admin-btn--danger" id="adminLogoutConfirmBtn">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                <span>Sign Out</span>
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="assets/js/admin.js?v=<?php echo rk_asset_v('assets/js/admin.js'); ?>"></script>
<?php if (!empty($admin_extra_js) && is_array($admin_extra_js)): ?>
    <?php foreach ($admin_extra_js as $extra_js_file): ?>
        <?php if (preg_match('#^https?://#i', $extra_js_file)): ?>
            <script src="<?php echo htmlspecialchars($extra_js_file); ?>"></script>
        <?php else: ?>
            <script src="<?php echo htmlspecialchars($extra_js_file); ?>?v=<?php echo rk_asset_v($extra_js_file); ?>"></script>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>

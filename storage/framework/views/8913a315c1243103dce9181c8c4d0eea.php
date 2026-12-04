<div class="cookie-bar">
<div class="js-cookie-consent cookie-consent fixed bottom-0 inset-x-0 pb-2 z-50">
    <div class="max-w-7xl mx-auto px-6">
        <div class="p-4 md:p-2 rounded-lg bg-yellow-100">
            <div class="flex items-center justify-between flex-wrap">
                <div class="max-w-full flex-1 items-center md:w-0 md:inline">
                    <p class="md:ml-3 text-white cookie-consent__message">

                        <?php echo trans('cookie-consent::texts.message'); ?>

                    </p>
                </div>
                <div class="mt-2 flex-shrink-0 w-full sm:mt-0 sm:w-auto">
				  <button class="js-cookie-consent-agree cookie-consent__agree cursor-pointer flex items-center justify-center px-4 py-2 rounded-md text-sm font-medium text-yellow-800 bg-yellow-400 hover:bg-yellow-300  cookie-settings" onclick="openCookieSettings()" style="display:none;">
                Cookie Settings
            </button>

            <button class="js-cookie-consent-agree cookie-consent__agree cursor-pointer flex items-center justify-center px-4 py-2 rounded-md text-sm font-medium text-yellow-800 bg-yellow-400 hover:bg-yellow-300  cookie-reject" onclick="rejectCookies()">
                Reject
            </button>
                    <button class="js-cookie-consent-agree cookie-consent__agree cursor-pointer flex items-center justify-center px-4 py-2 rounded-md text-sm font-medium text-yellow-800 bg-yellow-400 hover:bg-yellow-300">
                        <?php echo e(trans('cookie-consent::texts.agree')); ?>

                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- ===== Cookie Settings Modal ===== -->
<div id="cookieModal" class="cookie-modal">
    <div class="cookie-modal-content">
        <h3>Cookie Preferences</h3>

        <label>
            <input type="checkbox" checked disabled>
            Necessary cookies (required)
        </label>

        <label>
            <input type="checkbox" id="analyticsCookies">
            Analytics cookies
        </label>

        <label>
            <input type="checkbox" id="marketingCookies">
            Marketing cookies
        </label>

        <div class="cookie-modal-footer">
            <button class="cookie-btn cookie-reject" onclick="closeCookieSettings()">
                Cancel
            </button>
            <button class="cookie-btn cookie-accept" onclick="saveCookieSettings()">
                Save preferences
            </button>
        </div>
    </div>
</div>
<script>
function openCookieSettings() {
    document.getElementById('cookieModal').style.display = 'flex';
}

function closeCookieSettings() {
    document.getElementById('cookieModal').style.display = 'none';
}

function saveCookieSettings() {
    document.cookie = "analytics=" + (document.getElementById('analyticsCookies').checked ? 1 : 0) + "; path=/";
    document.cookie = "marketing=" + (document.getElementById('marketingCookies').checked ? 1 : 0) + "; path=/";

    // accept main consent
    document.querySelector('.js-cookie-consent-agree').click();
    closeCookieSettings();
}

function rejectCookies() {
    document.cookie = "analytics=0; path=/";
    document.cookie = "marketing=0; path=/";

    // hide bar manually
    document.querySelector('.js-cookie-consent').style.display = 'none';

    // optional: set a reject flag
    document.cookie = "cookie_consent_rejected=1; path=/";
}
</script>
<style>
/* === Cookie Consent Bar === */
.cookie-bar {
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;
    background:rgb(51, 50, 143);
    border-top: 1px solid #fde68a;
    z-index: 9999;
    font-family: Arial, sans-serif;
}

/* Container */
.cookie-consent-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

/* Text */
.cookie-consent-message {
    color: #fff;
    font-size: 14px;
    line-height: 1.5; 
    margin: 0;
}

/* Button */
.cookie-consent-accept {
    background: #f59e0b;
    color: #1f2937;
    border: none;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 600;
    border-radius: 4px;
    cursor: pointer;
}

.cookie-consent-accept:hover {
    background: #fbbf24;
}

/* Mobile */
@media (max-width: 768px) {
    .cookie-consent-inner {
        flex-direction: column;
        align-items: flex-start;
    }

    .cookie-consent-accept {
        width: 100%;
        text-align: center;
    }
}

/* ===== Modal ===== */
.cookie-modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 10000;
}

.cookie-modal-content {
    background: #ffffff;
    width: 90%;
    max-width: 420px;
    border-radius: 6px;
    padding: 20px;
}

.cookie-modal h3 {
    margin-top: 0;
    font-size: 18px;
}

.cookie-modal label {
    display: block;
    margin: 10px 0;
}

.cookie-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 16px;
}

/* Mobile */
@media (max-width: 768px) {
    .cookie-consent-inner {
        flex-direction: column;
        align-items: flex-start;
    }

    .cookie-btn {
        width: 100%;
    }
}
</style>
<?php /**PATH /home/blindsmarketco/production/resources/views/vendor/cookie-consent/dialogContents.blade.php ENDPATH**/ ?>
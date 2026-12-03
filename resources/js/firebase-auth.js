import { initializeApp, getApps, getApp } from 'firebase/app';
import { getAuth, GoogleAuthProvider, signInWithPopup, signInWithRedirect, getRedirectResult } from 'firebase/auth';

let cachedInstance = null;
let isAuthInProgress = false;
let isCheckingRedirect = false;

/**
 * Retrieve or initialize the Firebase app instance using configuration from the window.
 */
export function getFirebaseInstance() {
    if (cachedInstance) {
        return cachedInstance;
    }

    const config = window.__firebaseConfig || {};
    if (!config.projectId && !config.apiKey) {
        return null;
    }

    const app = getApps().length
        ? getApp()
        : initializeApp({
              apiKey: config.apiKey,
              authDomain: config.authDomain || (config.projectId ? `${config.projectId}.firebaseapp.com` : undefined),
              projectId: config.projectId,
              storageBucket: config.storageBucket,
              messagingSenderId: config.messagingSenderId,
              appId: config.appId,
              measurementId: config.measurementId,
          });

    const auth = getAuth(app);
    cachedInstance = { app, auth };
    return cachedInstance;
}

/**
 * Detect if the current device/browser is a mobile or tablet environment.
 */
export function isMobileDevice() {
    if (typeof window === 'undefined' || typeof navigator === 'undefined') {
        return false;
    }
    const ua = navigator.userAgent || navigator.vendor || window.opera || '';
    const isMobileUA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|mobile|CriOS/i.test(ua);
    const isTouchScreen = Boolean(navigator.maxTouchPoints && navigator.maxTouchPoints > 1 && window.innerWidth <= 1024);
    return isMobileUA || isTouchScreen;
}

/**
 * Perform Google sign-in via Firebase (Popup on all devices with clean Redirect fallback)
 * and authenticate with Laravel session.
 *
 * @param {'user'|'admin'} targetRole
 * @param {HTMLElement|null} buttonElement
 */
window.signInWithFirebaseGoogle = async function (targetRole = 'user', buttonElement = null) {
    if (isAuthInProgress) {
        console.warn('[Firebase Auth] Sign-in operation already in progress, ignoring duplicate call.');
        return;
    }

    const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');

    const fb = getFirebaseInstance();
    if (!fb || !window.__firebaseConfig?.projectId) {
        showAuthAlert(
            isEn
                ? 'Firebase credentials (FIREBASE_PROJECT_ID) are not configured. Please check server settings.'
                : 'لم يتم ضبط بيانات Firebase (FIREBASE_PROJECT_ID) في ملف الإعدادات .env. يرجى مراجعة إعدادات الخادم.',
            'error'
        );
        return;
    }

    isAuthInProgress = true;
    const originalContent = buttonElement ? (buttonElement.__firebaseOriginalHtml ?? buttonElement.innerHTML) : null;

    if (buttonElement) {
        if (buttonElement.__firebaseOriginalHtml === undefined) {
            buttonElement.__firebaseOriginalHtml = originalContent;
        }
        buttonElement.disabled = true;
        buttonElement.classList.add('opacity-75', 'cursor-wait');
        const loadingText = targetRole === 'admin'
            ? (isEn ? 'Verifying admin identity via Google...' : 'جاري التحقق من هوية المشرف عبر Google...')
            : (isEn ? 'Signing in with Google...' : 'جاري تسجيل الدخول عبر Google...');
        buttonElement.innerHTML = `
            <svg class="animate-spin size-5 shrink-0 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>${loadingText}</span>
        `;
    }

    const provider = new GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });

    const originalWindowOpen = window.open;
    let capturedPopup = null;
    let popupMonitorInterval = null;
    let popupGraceTimeout = null;
    let popupFocusHandler = null;
    let popupVisibilityHandler = null;
    let popupAuthSettled = false;
    let unhandledHandler = null;
    let timeoutId = null;

    const cleanupPopupMonitors = () => {
        popupAuthSettled = true;
        if (window.open !== originalWindowOpen) {
            window.open = originalWindowOpen;
        }
        if (popupMonitorInterval) {
            clearInterval(popupMonitorInterval);
            popupMonitorInterval = null;
        }
        if (popupGraceTimeout) {
            clearTimeout(popupGraceTimeout);
            popupGraceTimeout = null;
        }
        if (popupFocusHandler) {
            window.removeEventListener('focus', popupFocusHandler);
            popupFocusHandler = null;
        }
        if (popupVisibilityHandler) {
            document.removeEventListener('visibilitychange', popupVisibilityHandler);
            popupVisibilityHandler = null;
        }
    };

    try {
        // Safety timeout (60s) to guarantee the button never spins infinitely if the browser or popup hangs
        const timeoutPromise = new Promise((_, reject) => {
            timeoutId = setTimeout(() => {
                const timeoutErr = new Error('AUTH_TIMEOUT');
                timeoutErr.code = 'auth/timeout';
                reject(timeoutErr);
            }, 60000);
        });

        // Intercept unhandled assertion errors thrown inside Firebase popup event handlers
        const assertionPromise = new Promise((_, reject) => {
            unhandledHandler = (event) => {
                const msg = event?.reason?.message || String(event?.reason || '');
                if (msg.includes('Pending promise was never set') || msg.includes('INTERNAL ASSERTION')) {
                    event.preventDefault();
                    console.warn('[Firebase Auth] Intercepted internal popup assertion error:', msg);
                    const assertionErr = new Error('INTERNAL_ASSERTION_RACE');
                    assertionErr.code = 'auth/internal-assertion';
                    reject(assertionErr);
                }
            };
            window.addEventListener('unhandledrejection', unhandledHandler);
        });

        // Capture the OAuth popup reference so closing/cancelling it resets the button promptly
        const popupClosedPromise = new Promise((_, reject) => {
            const checkPopupClosed = () => {
                if (popupAuthSettled || !capturedPopup) return;
                let isClosed = false;
                try {
                    isClosed = Boolean(capturedPopup.closed);
                } catch {
                    isClosed = false;
                }
                if (isClosed && !popupGraceTimeout) {
                    popupGraceTimeout = setTimeout(() => {
                        if (!popupAuthSettled) {
                            const closedErr = new Error('Popup closed by user');
                            closedErr.code = 'auth/popup-closed-by-user';
                            reject(closedErr);
                        }
                    }, 600);
                }
            };

            window.open = function (...args) {
                const win = originalWindowOpen.apply(window, args);
                if (win && !capturedPopup) {
                    capturedPopup = win;
                    window.open = originalWindowOpen;
                    popupMonitorInterval = setInterval(checkPopupClosed, 200);
                    popupFocusHandler = () => setTimeout(checkPopupClosed, 150);
                    popupVisibilityHandler = () => {
                        if (!document.hidden) {
                            setTimeout(checkPopupClosed, 150);
                        }
                    };
                    window.addEventListener('focus', popupFocusHandler);
                    document.addEventListener('visibilitychange', popupVisibilityHandler);
                }
                return win;
            };
        });

        // Use signInWithPopup across all devices (including mobile) because modern mobile browsers
        // support popups initiated from user gestures, avoiding cross-site storage / redirect hangs.
        const popupPromise = signInWithPopup(fb.auth, provider).then((res) => {
            cleanupPopupMonitors();
            return res;
        });
        popupPromise.catch(() => {});

        const result = await Promise.race([
            popupPromise,
            popupClosedPromise,
            timeoutPromise,
            assertionPromise,
        ]);

        const idToken = await result.user.getIdToken();
        await postTokenToBackend(idToken, targetRole, buttonElement, originalContent);
    } catch (error) {
        console.error('[Firebase Auth Error]', error);
        if (error.code === 'auth/popup-blocked') {
            // Popup blocked on browser: fallback to redirect flow
            console.info('[Firebase Auth] Popup was blocked, falling back to redirect flow.');
            try {
                sessionStorage.setItem('firebase_auth_role', targetRole);
                sessionStorage.setItem('firebase_auth_in_progress', 'true');
                await signInWithRedirect(fb.auth, provider);
                return;
            } catch (redirectError) {
                sessionStorage.removeItem('firebase_auth_role');
                sessionStorage.removeItem('firebase_auth_in_progress');
                showAuthAlert(getFirebaseErrorMessage(redirectError), 'error');
            }
        } else if (error.code === 'auth/popup-closed-by-user') {
            showAuthAlert(getFirebaseErrorMessage(error), 'info');
        } else if (error.code === 'auth/cancelled-popup-request') {
            // Ignored when multiple popups triggered
        } else {
            showAuthAlert(getFirebaseErrorMessage(error), 'error');
        }
        resetButton(buttonElement, originalContent);
    } finally {
        cleanupPopupMonitors();
        if (timeoutId) {
            clearTimeout(timeoutId);
        }
        if (unhandledHandler) {
            window.removeEventListener('unhandledrejection', unhandledHandler);
        }
        isAuthInProgress = false;
    }
};

/**
 * Send verified Firebase ID token to the Laravel session endpoint.
 */
async function postTokenToBackend(idToken, targetRole, buttonElement, originalContent) {
    const endpoint = targetRole === 'admin'
        ? '/admin/auth/google/firebase'
        : '/auth/google/firebase';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_token"]')?.value;

    const pageLocale = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en') ? 'en' : 'ar';

    const abortController = new AbortController();
    const abortTimeout = setTimeout(() => abortController.abort(), 20000);

    let response;
    let data = {};

    try {
        response = await fetch(endpoint, {
            method: 'POST',
            signal: abortController.signal,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
                'X-Locale': pageLocale,
                'Accept-Language': pageLocale === 'ar' ? 'ar,en;q=0.9' : 'en,ar;q=0.9',
            },
            body: JSON.stringify({
                id_token: idToken,
                remember: true,
            }),
        });

        data = await response.json().catch(() => ({}));
    } catch (networkErr) {
        console.error('[Firebase Auth] Backend communication error:', networkErr);
        const isTimeout = networkErr.name === 'AbortError';
        const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');
        showAuthAlert(
            isTimeout
                ? (isEn ? 'Connection timed out while verifying login with server. Please try again.' : 'استغرقت عملية التحقق مع الخادم وقتاً أطول من المتوقع. يرجى إعادة المحاولة.')
                : (isEn ? 'Network error occurred while connecting to server. Please try again.' : 'حدث خطأ في الاتصال بالخادم. يرجى التحقق من اتصالك بالإنترنت وإعادة المحاولة.'),
            'error'
        );
        resetButton(buttonElement, originalContent);
        return;
    } finally {
        clearTimeout(abortTimeout);
    }

    // Comprehensive translation mapping for auth alerts
    const errorTranslationsAr = {
        'Your account is temporarily suspended, please review the platform administration.': 'حسابك موقوف مؤقتاً، يرجى مراجعة إدارة المنصة.',
        'Your account is under review and pending approval from the platform administration. Please wait until the account is approved to be able to log in.': 'حسابك قيد المراجعة وبانتظار موافقة إدارة المنصة. يرجى الانتظار حتى يتم اعتماد الحساب لتتمكن من تسجيل الدخول.',
        'Your account was created successfully and is under review pending approval from the platform administration. Please wait until the account is approved to be able to log in.': 'تم إنشاء حسابك بنجاح وهو قيد المراجعة وبانتظار موافقة إدارة المنصة. يرجى الانتظار حتى يتم اعتماد الحساب لتتمكن من تسجيل الدخول.',
        'This account has been suspended. Please contact the platform administration.': 'تم إيقاف هذا الحساب. يرجى التواصل مع إدارة المنصة.',
        'Invalid or expired credentials. Please try again.': 'بيانات الاعتماد غير صالحة أو انتهت مدتها. يرجى المحاولة مرة أخرى.',
        'Sign in failed. Please try again.': 'فشل تسجيل الدخول. يرجى المحاولة مرة أخرى.',
        'These credentials do not match our records.': 'بيانات الاعتماد هذه لا تتطابق مع سجلاتنا.',
        'The selected email is invalid.': 'البريد الإلكتروني المدخل غير صالح.',
    };

    const errorTranslationsEn = {
        'حسابك موقوف مؤقتاً، يرجى مراجعة إدارة المنصة.': 'Your account is temporarily suspended, please review the platform administration.',
        'حسابك قيد المراجعة وبانتظار موافقة إدارة المنصة. يرجى الانتظار حتى يتم اعتماد الحساب لتتمكن من تسجيل الدخول.': 'Your account is under review and pending approval from the platform administration. Please wait until the account is approved to be able to log in.',
        'تم إنشاء حسابك بنجاح وهو قيد المراجعة وبانتظار موافقة إدارة المنصة. يرجى الانتظار حتى يتم اعتماد الحساب لتتمكن من تسجيل الدخول.': 'Your account was created successfully and is under review pending approval from the platform administration. Please wait until the account is approved to be able to log in.',
        'تم إيقاف هذا الحساب. يرجى التواصل مع إدارة المنصة.': 'This account has been suspended. Please contact the platform administration.',
        'فشل تسجيل الدخول. يرجى المحاولة مرة أخرى.': 'Sign in failed. Please try again.',
    };

    const isPending = data.status === 'pending'
        || data.type === 'info'
        || Boolean(
            data.message && (
                data.message.includes('المراجعة') ||
                data.message.includes('موافقة') ||
                data.message.toLowerCase().includes('under review') ||
                data.message.toLowerCase().includes('pending approval')
            )
        );

    if (isPending) {
        const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');
        let infoMessage = data.message || (isEn
            ? 'Your account is under review and pending approval from the platform administration. Please wait until the account is approved to be able to log in.'
            : 'حسابك قيد المراجعة وبانتظار موافقة إدارة المنصة. يرجى الانتظار حتى يتم اعتماد الحساب لتتمكن من تسجيل الدخول.');

        if (!isEn && errorTranslationsAr[infoMessage]) {
            infoMessage = errorTranslationsAr[infoMessage];
        } else if (isEn && errorTranslationsEn[infoMessage]) {
            infoMessage = errorTranslationsEn[infoMessage];
        }

        showAuthAlert(infoMessage, 'info', isEn ? 'Account Pending Approval' : 'الحساب بانتظار الموافقة');
        resetButton(buttonElement, originalContent);
        return;
    }

    if (response.ok && data.success) {
        if (buttonElement) {
            const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');
            buttonElement.innerHTML = `
                <svg class="size-5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>${isEn ? 'Signed in successfully! Redirecting...' : 'تم الدخول بنجاح! جاري التوجيه...'}</span>
            `;
        }
        window.location.href = data.redirect || (targetRole === 'admin' ? '/admin/dashboard' : '/dashboard');
    } else {
        const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');
        let errorMessage = data.message || (isEn ? 'Sign in failed. Please try again.' : 'فشل تسجيل الدخول. يرجى المحاولة مرة أخرى.');

        if (!isEn && errorTranslationsAr[errorMessage]) {
            errorMessage = errorTranslationsAr[errorMessage];
        } else if (isEn && errorTranslationsEn[errorMessage]) {
            errorMessage = errorTranslationsEn[errorMessage];
        }

        showAuthAlert(errorMessage, 'error');
        resetButton(buttonElement, originalContent);
    }
}

function getFirebaseErrorMessage(error) {
    const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');
    const code = error?.code || '';
    const message = error?.message || '';

    const arErrors = {
        'auth/popup-closed-by-user': 'تم إغلاق نافذة تسجيل الدخول عبر Google.',
        'auth/redirect-cancelled-by-user': 'تم إلغاء عملية تسجيل الدخول عبر Google.',
        'auth/popup-blocked': 'تم حظر النافذة المنبثقة من قبل المتصفح. يرجى السماح بالنوافذ المنبثقة لمنصة الأمين.',
        'auth/network-request-failed': 'تعذر الاتصال بالخادم. يرجى التحقق من اتصالك بالإنترنت والمحاولة مجدداً.',
        'auth/unauthorized-domain': 'نطاق هذا الموقع غير مصرح به في إعدادات Google Firebase. يرجى إضافته إلى النطاقات المصرح بها (Authorized Domains) في Firebase Console.',
        'auth/operation-not-allowed': 'خدمة تسجيل الدخول عبر Google غير مفعلة حالياً في إعدادات المشروع.',
        'auth/user-disabled': 'تم تعطيل هذا الحساب. يرجى التواصل مع الدعم الفني.',
        'auth/account-exists-with-different-credential': 'يوجد حساب مسجل بالفعل بنفس البريد الإلكتروني ولكن بطريقة تسجيل دخول مختلفة.',
        'auth/invalid-credential': 'بيانات الاعتماد غير صالحة أو انتهت مدتها. يرجى المحاولة مرة أخرى.',
        'auth/timeout': 'استغرقت عملية تسجيل الدخول وقتاً أطول من المتوقع. يرجى إعادة المحاولة.',
        'auth/internal-assertion': 'حدث تعارض في نافذة تسجيل الدخول المنبثقة. يرجى إعادة المحاولة.',
    };

    const enErrors = {
        'auth/popup-closed-by-user': 'Google sign-in popup was closed.',
        'auth/redirect-cancelled-by-user': 'Google sign-in operation was cancelled.',
        'auth/popup-blocked': 'Popup was blocked by your browser. Please allow popups for this site.',
        'auth/network-request-failed': 'Network connection failed. Please check your internet connection.',
        'auth/unauthorized-domain': 'This domain is not authorized in Firebase Console settings.',
        'auth/operation-not-allowed': 'Google sign-in is not enabled in Firebase Console.',
        'auth/user-disabled': 'This account has been disabled.',
        'auth/account-exists-with-different-credential': 'An account already exists with the same email address but different sign-in credentials.',
        'auth/invalid-credential': 'Invalid or expired credentials. Please try again.',
        'auth/timeout': 'Sign-in operation timed out. Please try again.',
        'auth/internal-assertion': 'A popup conflict occurred. Please try again.',
    };

    if (isEn && enErrors[code]) {
        return enErrors[code];
    }
    if (!isEn && arErrors[code]) {
        return arErrors[code];
    }
    if (!isEn) {
        return message && /[\u0600-\u06FF]/.test(message)
            ? message
            : 'حدث خطأ أثناء تسجيل الدخول عبر Google. يرجى إعادة المحاولة.';
    }
    return message || 'An unexpected error occurred during Google Sign-in.';
}

function resetButton(buttonElement, originalContent = null) {
    if (!buttonElement) return;
    const html = originalContent ?? buttonElement.__firebaseOriginalHtml;
    buttonElement.disabled = false;
    buttonElement.classList.remove('opacity-75', 'cursor-wait');
    if (html !== undefined && html !== null) {
        buttonElement.innerHTML = html;
        delete buttonElement.__firebaseOriginalHtml;
    }
}

function showAuthAlert(message, type = 'error', titleOverride = null) {
    let alertBox = document.getElementById('firebase-auth-alert');
    if (!alertBox) {
        alertBox = document.createElement('div');
        alertBox.id = 'firebase-auth-alert';
        document.body.appendChild(alertBox);
    }

    const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');
    const isError = type === 'error';
    const alertTitle = titleOverride || (isError
        ? (isEn ? 'Sign In Alert' : 'تنبيه تسجيل الدخول')
        : (isEn ? 'Notice' : 'إشعار'));

    alertBox.className = `fixed top-6 inset-x-4 sm:inset-x-auto sm:end-8 z-[99999] max-w-md p-4 rounded-2xl shadow-2xl transition-all duration-300 font-['Cairo'] flex items-start gap-3 text-sm border backdrop-blur-md ${
        isError
            ? 'bg-rose-50/95 border-rose-200 text-rose-900 dark:bg-rose-950/95 dark:border-rose-900 dark:text-rose-100 shadow-rose-500/10'
            : 'bg-blue-50/95 border-blue-200 text-blue-900 dark:bg-blue-950/95 dark:border-blue-900 dark:text-blue-100 shadow-blue-500/10'
    }`;

    alertBox.innerHTML = `
        <svg class="size-5 shrink-0 ${isError ? 'text-rose-600' : 'text-blue-600'} mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${
                isError
                    ? 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'
                    : 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
            }"/>
        </svg>
        <div class="flex-1">
            <p class="font-bold mb-0.5">${alertTitle}</p>
            <p class="text-xs leading-relaxed opacity-90">${message}</p>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-current opacity-60 hover:opacity-100 p-1">
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    `;

    setTimeout(() => {
        if (alertBox && alertBox.parentElement) {
            alertBox.remove();
        }
    }, 8000);
}

// Auto-bind to elements with data-firebase-auth attribute on DOM ready
function initFirebaseAuthButtons() {
    document.querySelectorAll('[data-firebase-auth]').forEach((btn) => {
        if (btn.dataset.firebaseBound === 'true') {
            return;
        }
        btn.dataset.firebaseBound = 'true';
        btn.addEventListener('click', (e) => {
            const role = btn.getAttribute('data-firebase-auth') || 'user';
            // If Firebase is configured, handle via Firebase SDK
            if (window.__firebaseConfig?.projectId) {
                e.preventDefault();
                e.stopPropagation();
                window.signInWithFirebaseGoogle(role, btn);
            }
        });
    });
}

// Check for redirect result on page load (if user was redirected)
async function checkRedirectResult() {
    if (isCheckingRedirect) {
        return;
    }

    const isRedirectPending = sessionStorage.getItem('firebase_auth_in_progress') === 'true';
    if (!isRedirectPending) {
        return;
    }

    isCheckingRedirect = true;
    const targetRole = sessionStorage.getItem('firebase_auth_role') || 'user';
    const isEn = (document.documentElement.lang || 'ar').toLowerCase().startsWith('en');

    // Find the matching Google auth button on the page to display loading state
    const btn = document.querySelector(`[data-firebase-auth="${targetRole}"]`) || document.querySelector('[data-firebase-auth]');
    const originalContent = btn ? btn.innerHTML : null;

    if (btn) {
        if (btn.__firebaseOriginalHtml === undefined) {
            btn.__firebaseOriginalHtml = originalContent;
        }
        btn.disabled = true;
        btn.classList.add('opacity-75', 'cursor-wait');
        const loadingText = targetRole === 'admin'
            ? (isEn ? 'Completing admin Google sign-in...' : 'جاري استكمال تسجيل دخول المشرف عبر Google...')
            : (isEn ? 'Completing Google sign-in...' : 'جاري استكمال تسجيل الدخول عبر Google...');
        btn.innerHTML = `
            <svg class="animate-spin size-5 shrink-0 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>${loadingText}</span>
        `;
    }

    let timeoutId = null;

    try {
        const fb = getFirebaseInstance();
        if (!fb?.auth) {
            sessionStorage.removeItem('firebase_auth_in_progress');
            sessionStorage.removeItem('firebase_auth_role');
            resetButton(btn, originalContent);
            return;
        }

        // Safety timeout (12s) to ensure the redirect check NEVER hangs indefinitely
        const timeoutPromise = new Promise((_, reject) => {
            timeoutId = setTimeout(() => {
                const timeoutErr = new Error('REDIRECT_TIMEOUT');
                timeoutErr.code = 'auth/timeout';
                reject(timeoutErr);
            }, 12000);
        });

        let result = null;
        try {
            result = await Promise.race([
                getRedirectResult(fb.auth),
                timeoutPromise,
            ]);
        } catch (raceErr) {
            console.warn('[Firebase Auth] getRedirectResult error or timeout:', raceErr);
            // Check if user was already restored in auth state
            if (fb.auth.currentUser) {
                result = { user: fb.auth.currentUser };
            } else {
                throw raceErr;
            }
        }

        // If result was null, also check if currentUser was restored
        if (!result?.user && fb.auth.currentUser) {
            result = { user: fb.auth.currentUser };
        }

        sessionStorage.removeItem('firebase_auth_in_progress');
        sessionStorage.removeItem('firebase_auth_role');

        if (result && result.user) {
            const idToken = await result.user.getIdToken();
            await postTokenToBackend(idToken, targetRole, btn, originalContent);
        } else {
            resetButton(btn, originalContent);
        }
    } catch (err) {
        console.error('[Firebase Auth] Redirect result check error:', err);
        sessionStorage.removeItem('firebase_auth_in_progress');
        sessionStorage.removeItem('firebase_auth_role');
        resetButton(btn, originalContent);

        if (err?.code === 'auth/redirect-cancelled-by-user' || err?.code === 'auth/popup-closed-by-user') {
            showAuthAlert(getFirebaseErrorMessage(err), 'info');
        } else if (err?.code === 'auth/timeout') {
            showAuthAlert(getFirebaseErrorMessage(err), 'error');
        } else if (err?.code) {
            showAuthAlert(getFirebaseErrorMessage(err), 'error');
        }
    } finally {
        if (timeoutId) {
            clearTimeout(timeoutId);
        }
        isCheckingRedirect = false;
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initFirebaseAuthButtons();
        checkRedirectResult();
    });
} else {
    initFirebaseAuthButtons();
    checkRedirectResult();
}

// Support Livewire SPA page transitions
document.addEventListener('livewire:navigated', () => {
    isAuthInProgress = false;
    initFirebaseAuthButtons();
    checkRedirectResult();
});

// Restore Google auth buttons when navigating back via browser history / bfcache
window.addEventListener('pageshow', () => {
    isAuthInProgress = false;
    isCheckingRedirect = false;
    document.querySelectorAll('[data-firebase-auth]').forEach((btn) => {
        if (btn.__firebaseOriginalHtml !== undefined) {
            resetButton(btn);
        }
    });
});

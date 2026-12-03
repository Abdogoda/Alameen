<!-- Global Alameen Confirmation Modal -->
<div 
    id="alameen-confirm-modal" 
    class="modal-backdrop fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 modal-hidden bg-slate-950/60 backdrop-blur-xs select-none"
    role="dialog"
    aria-modal="true"
    aria-labelledby="alameen-confirm-title"
    aria-describedby="alameen-confirm-message"
    onclick="if(event.target === this) window.handleConfirmModalCancel()"
>
    <div 
        class="modal-content bg-white dark:bg-slate-900 rounded-3xl max-w-md w-full p-6 sm:p-7 flex flex-col gap-5 shadow-2xl border border-[#DEE8F7] dark:border-slate-800 transform transition-all text-center"
        onclick="event.stopPropagation()"
    >
        {{-- Warning / Danger Icon Badge --}}
        <div class="mx-auto size-14 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 flex items-center justify-center shadow-xs">
            <svg class="size-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>

        {{-- Title & Message --}}
        <div class="flex flex-col gap-2">
            <h3 id="alameen-confirm-title" class="font-['Baloo_Bhaijaan_2'] font-bold text-xl text-slate-900 dark:text-white leading-tight">
                {{ __('تأكيد الإجراء') }}
            </h3>
            <p id="alameen-confirm-message" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed font-medium">
                {{ __('هل أنت متأكد من رغبتك في المتابعة؟') }}
            </p>
        </div>

        {{-- Optional Admin Password Confirmation --}}
        <div id="alameen-confirm-password-wrapper" class="hidden flex-col gap-1.5 text-start">
            <label for="alameen-confirm-password-input" class="block text-xs font-bold text-slate-800 dark:text-slate-200">
                <span>{{ __('كلمة مرور المشرف لتأكيد الحذف') }}</span>
                <span class="text-rose-500 font-bold">*</span>
            </label>
            <div class="relative">
                <input
                    type="password"
                    id="alameen-confirm-password-input"
                    autocomplete="current-password"
                    placeholder="••••••••••••"
                    onkeydown="if (event.key === 'Enter') { event.preventDefault(); window.handleConfirmModalSubmit(); }"
                    oninput="const errEl = document.getElementById('alameen-confirm-password-error'); if (errEl) errEl.classList.add('hidden'); this.classList.remove('border-rose-400', 'dark:border-rose-500');"
                    class="w-full h-11 ps-4 pe-11 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:border-rose-600 focus:ring-2 focus:ring-rose-500/20 transition-all font-mono"
                >
                <button
                    type="button"
                    onclick="window.toggleConfirmModalPasswordVisibility()"
                    class="absolute inset-y-0 end-0 flex items-center pe-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer transition-colors"
                    tabindex="-1"
                    aria-label="{{ __('إظهار / إخفاء كلمة المرور') }}"
                >
                    <svg id="alameen-confirm-eye-open" class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg id="alameen-confirm-eye-closed" class="size-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                </button>
            </div>
            <p id="alameen-confirm-password-error" class="hidden text-xs font-bold text-rose-600 dark:text-rose-400">
                {{ __('يرجى إدخال كلمة مرور المشرف لتأكيد عملية الحذف.') }}
            </p>
            <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">
                {{ __('أدخل كلمة مرور حسابك كمسؤول للتحقق من هويتك وتأكيد تنفيذ عملية الحذف نهائياً.') }}
            </span>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-3 pt-2">
            <button 
                type="button" 
                id="alameen-confirm-btn" 
                onclick="window.handleConfirmModalSubmit()" 
                class="flex-1 h-11 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer"
            >
                {{ __('نعم، تأكيد') }}
            </button>
            <button 
                type="button" 
                id="alameen-confirm-cancel" 
                onclick="window.handleConfirmModalCancel()" 
                class="flex-1 h-11 px-5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs transition-all flex items-center justify-center cursor-pointer border border-slate-200 dark:border-slate-700"
            >
                {{ __('إلغاء الأمر') }}
            </button>
        </div>
    </div>
</div>


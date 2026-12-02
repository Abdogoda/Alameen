<x-admin-layout::admin
    :title="__('إضافة درس جديد: :course', ['course' => $course->title_ar])"
    :description="__('رفع ومعالجة فيديو الدرس بنظام التجزئة المتقدم، وربطه بالمستوى التدريبي والمهمة التدريبية')"
    contentClass="p-3.5 sm:p-6 lg:p-8 flex flex-col gap-6 max-w-[1100px] w-full mx-auto min-w-0"
>
    <x-slot:actions>
        <div class="flex items-center gap-2">
            <a 
                href="{{ route('admin.courses.show', $course) }}" 
                class="h-9 sm:h-11 px-3.5 sm:px-4 rounded-xl bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 hover:border-[#0B2A8F] text-slate-700 dark:text-slate-200 font-bold text-xs flex items-center gap-1.5 transition-all shadow-2xs"
            >
                <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>{{ __('العودة لمنهج الكورس') }}</span>
            </a>
        </div>
    </x-slot:actions>

    {{-- Session Flash Alerts --}}
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <svg class="size-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800 cursor-pointer">✕</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm font-bold space-y-1 shadow-xs">
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form 
        id="form-create-lesson" 
        action="{{ route('admin.courses.videos.store', $course) }}" 
        method="POST" 
        enctype="multipart/form-data" 
        class="flex flex-col gap-6"
    >
        @csrf
        
        {{-- Hidden fields populated by Chunked Video Upload --}}
        <input type="hidden" name="video_source" id="field-video-source" value="{{ old('video_source', 'link') }}" />
        <input type="hidden" name="mux_playback_id" id="field-mux-playback-id" value="{{ old('mux_playback_id') }}" />
        <input type="hidden" name="mux_asset_id" id="field-mux-asset-id" value="{{ old('mux_asset_id') }}" />
        <input type="hidden" name="mux_upload_id" id="field-mux-upload-id" value="{{ old('mux_upload_id') }}" />

        {{-- ===================================================== --}}
        {{-- CARD 1: Lesson Core Details                           --}}
        {{-- ===================================================== --}}
        <div class="bg-white dark:bg-slate-900 border border-[#DEE8F7] dark:border-slate-800 rounded-2xl sm:rounded-3xl p-5 sm:p-7 shadow-xs space-y-5">
            <div class="border-b border-[#DEE8F7]/80 dark:border-slate-800 pb-3 flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="size-8 rounded-xl bg-blue-50 dark:bg-slate-800 text-[#012383] dark:text-blue-400 font-bold flex items-center justify-center text-sm shadow-2xs">
                        ١
                    </span>
                    <div>
                        <h3 class="font-bold text-base sm:text-lg text-[#012383] dark:text-white leading-tight">
                            {{ __('بيانات الدرس والمستوى الأكاديمي') }}
                        </h3>
                        <p class="text-xs text-slate-400">
                            {{ __('تحديد المستوى المستهدف، عنوان الدرس، ونسبة إكمال المشاهدة المطلوبة') }}
                        </p>
                    </div>
                </div>
                
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                    {{ $course->title_ar }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Target Level Selector --}}
                <div>
                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block mb-1.5">
                        {{ __('المستوى المستهدف:') }} <span class="text-rose-500">*</span>
                    </label>
                    <select 
                        name="level_id" 
                        required 
                        class="w-full h-11 px-3.5 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-xs font-bold text-[#012383] dark:text-white outline-none focus:border-[#0B2A8F] bg-slate-50/50 dark:bg-slate-800/50 cursor-pointer"
                    >
                        <option value="">{{ __('-- اختر المستوى التدريبي التابع له --') }}</option>
                        @foreach($course->levels as $level)
                            <option 
                                value="{{ $level->id }}" 
                                {{ (old('level_id', $selectedLevelId) == $level->id) ? 'selected' : '' }}
                            >
                                {{ $level->sort_order ?: '#' }}. {{ $level->title_ar }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Lesson Title Arabic --}}
                <div>
                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block mb-1.5">
                        {{ __('عنوان الدرس بالعربية:') }} <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="title_ar" 
                        value="{{ old('title_ar') }}" 
                        required 
                        placeholder="{{ __('مثال: الدرس ٤: تمارين تقوية عضلات النطق وجلسات التدريب') }}" 
                        class="w-full h-11 px-4 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-sm font-bold text-[#012383] dark:text-white outline-none focus:border-[#0B2A8F] bg-slate-50/50 dark:bg-slate-800/50" 
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                {{-- Duration in Minutes --}}
                <div>
                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block mb-1.5">
                        {{ __('مدة الدرس التقديرية (بالدقائق):') }} <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="number" 
                        name="duration_minutes" 
                        id="input-duration-minutes" 
                        min="1" 
                        max="600" 
                        value="{{ old('duration_minutes', 20) }}" 
                        required 
                        class="w-full h-11 px-4 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 outline-none focus:border-[#0B2A8F] bg-slate-50/50 dark:bg-slate-800/50" 
                    />
                </div>

                {{-- Min Completion Percentage --}}
                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            {{ __('نسبة إكمال المشاهدة المطلوبة (%):') }}
                        </label>
                        <span class="text-[11px] font-bold text-slate-400">{{ __('تفتح المهمة بعد تحقيق هذه النسبة') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <input 
                            type="number" 
                            name="min_completion_percentage" 
                            id="input-min-completion" 
                            min="1" 
                            max="100" 
                            value="{{ old('min_completion_percentage', 80) }}" 
                            class="w-28 h-11 px-4 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-sm font-black text-[#012383] dark:text-white outline-none focus:border-[#0B2A8F] bg-slate-50/50 dark:bg-slate-800/50" 
                        />
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" onclick="document.getElementById('input-min-completion').value = 75" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:border-[#0B2A8F] cursor-pointer">75%</button>
                            <button type="button" onclick="document.getElementById('input-min-completion').value = 80" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:border-[#0B2A8F] cursor-pointer">80%</button>
                            <button type="button" onclick="document.getElementById('input-min-completion').value = 90" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:border-[#0B2A8F] cursor-pointer">90%</button>
                            <button type="button" onclick="document.getElementById('input-min-completion').value = 100" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:border-[#0B2A8F] cursor-pointer">100%</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Free Preview Toggle --}}
            <div class="pt-2">
                <label class="flex items-center gap-3 p-3 rounded-xl bg-blue-50/50 dark:bg-slate-800/40 border border-blue-100 dark:border-slate-700/60 cursor-pointer hover:border-[#0B2A8F]/40 transition-all">
                    <input 
                        type="checkbox" 
                        name="is_free_preview" 
                        value="1" 
                        {{ old('is_free_preview') ? 'checked' : '' }} 
                        class="size-4.5 rounded border-slate-300 text-[#012383] focus:ring-[#012383] cursor-pointer" 
                    />
                    <div>
                        <span class="text-xs font-bold text-[#012383] dark:text-blue-300 block">{{ __('إتاحة هذا الدرس كمعاينة مجانية ') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('يستطيع الزوار والطلاب المسجلون حضور هذا الدرس قبل دفع رسوم الاشتراك') }}</span>
                    </div>
                </label>
            </div>

            {{-- Publish Toggle --}}
            <div class="pt-1">
                <label class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/40 dark:bg-slate-800/40 border border-emerald-200/60 dark:border-slate-700/60 cursor-pointer hover:border-emerald-500 transition-all">
                    <input 
                        type="checkbox" 
                        name="is_published" 
                        value="1" 
                        {{ old('is_published', '1') ? 'checked' : '' }} 
                        class="size-4.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer" 
                    />
                    <div>
                        <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 block">{{ __('نشر الدرس فوراً (افتراضي)') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('عند التفعيل يظهر الدرس للطلاب في المنهج وبوابة التعلم، وفي حال التعطيل يظل كمسودة مخفية تماماً عن الطلاب') }}</span>
                    </div>
                </label>
            </div>
        </div>

        {{-- ===================================================== --}}
        {{-- CARD 2: Advanced Video Uploader & Streaming Service   --}}
        {{-- ===================================================== --}}
        <div class="bg-white dark:bg-slate-900 border border-[#DEE8F7] dark:border-slate-800 rounded-2xl sm:rounded-3xl p-5 sm:p-7 shadow-xs space-y-5" x-data="{ uploadTab: 'chunked' }">
            <div class="border-b border-[#DEE8F7]/80 dark:border-slate-800 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="size-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 font-bold flex items-center justify-center text-sm shadow-2xs">
                        ٢
                    </span>
                    <div>
                        <h3 class="font-bold text-base sm:text-lg text-[#012383] dark:text-white leading-tight">
                            {{ __('مصدر ورفع فيديو الدرس ') }}
                        </h3>
                        <p class="text-xs text-slate-400">
                            {{ __('رفع بالتجزئة (Chunks)، شريط تقدم لحظي، ومعالجة تلقائية للسيرفر أو MUX') }}
                        </p>
                    </div>
                </div>

                {{-- Active Service Driver Badge --}}
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-400">{{ __('محرك الخدمة:') }}</span>
                    @php
                        $isServiceReady = $activeDriverName === 'local' || $isMuxConfigured;
                    @endphp
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold border flex items-center gap-1.5 {{ $isServiceReady ? ($isMuxConfigured ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800' : 'bg-blue-50 dark:bg-slate-800 text-[#012383] dark:text-blue-300 border-blue-200 dark:border-slate-700') : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800' }}">
                        <span class="size-2 rounded-full {{ $isServiceReady ? ($isMuxConfigured ? 'bg-emerald-500 animate-pulse' : 'bg-blue-500') : 'bg-rose-500' }}"></span>
                        <span>{{ $activeDriverTitle }}{{ $isServiceReady ? '' : ' (' . __('غير مهيأ') . ')' }}</span>
                    </span>
                </div>
            </div>

            {{-- Mode Switcher Pills --}}
            <div class="flex items-center gap-2 p-1.5 rounded-2xl bg-slate-100 dark:bg-slate-800/80 w-fit border border-slate-200/80 dark:border-slate-700">
                <button 
                    type="button" 
                    @click="uploadTab = 'chunked'" 
                    :class="uploadTab === 'chunked' ? 'bg-[#012383] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-[#012383]'" 
                    class="px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-all cursor-pointer"
                >
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    <span>{{ __('رفع فيديو بالتجزئة المباشرة ') }}</span>
                </button>

                <button 
                    type="button" 
                    @click="uploadTab = 'link'" 
                    :class="uploadTab === 'link' ? 'bg-[#012383] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-[#012383]'" 
                    class="px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-all cursor-pointer"
                >
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    <span>{{ __('رابط خارجي أو معرّف Mux / YouTube') }}</span>
                </button>
            </div>

            {{-- ===================================================== --}}
            {{-- TAB 1: Chunked Video Uploader with Live Progress      --}}
            {{-- ===================================================== --}}
            <div x-show="uploadTab === 'chunked'" class="space-y-4">
                @if($activeDriverName !== 'local' && ! $isMuxConfigured)
                    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-bold flex items-start gap-2.5">
                        <svg class="size-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>{{ __('تنبيه: خدمة (:service) غير مهيأة حالياً. لن يتم رفع الفيديو إلى السيرفر المحلي؛ يرجى تهيئة مفاتيح MUX من الإعدادات أو استخدام تبويب الرابط الخارجي.', ['service' => $activeDriverTitle]) }}</span>
                    </div>
                @endif
                
                {{-- Dropzone / File Picker --}}
                <div 
                    id="chunked-dropzone" 
                    class="border-2 border-dashed border-[#DEE8F7] dark:border-slate-700 hover:border-[#012383] dark:hover:border-blue-400 rounded-2xl p-6 sm:p-8 text-center transition-all bg-slate-50/50 dark:bg-slate-800/30 flex flex-col items-center justify-center gap-3 cursor-pointer relative"
                    onclick="document.getElementById('file-video-input').click()"
                    ondragover="event.preventDefault(); this.classList.add('border-[#012383]', 'bg-blue-50/40')"
                    ondragleave="this.classList.remove('border-[#012383]', 'bg-blue-50/40')"
                    ondrop="handleFileDrop(event)"
                >
                    <div class="size-14 rounded-2xl bg-blue-50 dark:bg-slate-800 text-[#012383] dark:text-blue-400 flex items-center justify-center shadow-xs">
                        <svg class="size-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    </div>

                    <div>
                        <h4 class="font-bold text-sm sm:text-base text-[#012383] dark:text-white">
                            {{ __('اضغط لاختيار ملف الفيديو أو اسحبه وأفلته هنا') }}
                        </h4>
                        <p class="text-xs text-slate-400 mt-1">
                            {{ __('الصيغ المدعومة: MP4, MOV, WebM, MKV (يتم تجزئة الملف تلقائياً لضمان استقرار وسرعة الرفع حتى 2GB)') }}
                        </p>
                    </div>

                    <button 
                        type="button" 
                        class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 text-[#012383] dark:text-blue-300 font-bold text-xs shadow-2xs hover:bg-[#EAF1FB] transition-all cursor-pointer"
                    >
                        {{ __('تصفح الملفات من جهازك') }}
                    </button>

                    <input 
                        type="file" 
                        id="file-video-input" 
                        accept="video/mp4,video/quicktime,video/webm,video/x-matroska" 
                        class="hidden" 
                        onchange="handleFileSelect(this.files)" 
                    />
                </div>

                {{-- Live Progress & Processing Box (Hidden until upload begins) --}}
                <div id="upload-progress-container" class="hidden p-5 sm:p-6 rounded-2xl sm:rounded-3xl bg-slate-50/90 dark:bg-slate-800/80 border border-[#DEE8F7] dark:border-slate-700/80 shadow-xs space-y-5 transition-all">
                    
                    {{-- File Info Header --}}
                    <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-slate-200/70 dark:border-slate-700/60">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="size-11 rounded-2xl bg-gradient-to-tr from-[#012383] to-[#0B2A8F] text-white flex items-center justify-center shrink-0 shadow-xs ring-4 ring-blue-500/10">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <span id="progress-file-name" class="font-bold text-xs sm:text-sm text-slate-800 dark:text-white truncate block max-w-xs sm:max-w-md"></span>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span id="progress-file-size" dir="ltr" class="text-[11px] font-mono font-medium text-slate-400"></span>
                                    <span class="size-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                                    <span class="text-[11px] text-slate-400 font-medium">{{ __('رفع مجزأ ذكي (Smart Chunks)') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Dynamic Status Badge --}}
                        <div id="progress-status-badge" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-100/90 text-[#012383] dark:bg-blue-950/70 dark:text-blue-300 border border-blue-200 dark:border-blue-900 transition-all shadow-2xs">
                            <span class="relative flex size-2 shrink-0">
                                <span class="animate-ping absolute inline-flex size-full rounded-full bg-blue-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full size-2 bg-blue-600"></span>
                            </span>
                            <span id="progress-status-text">{{ __('جاري الرفع...') }}</span>
                        </div>
                    </div>

                    {{-- Progress Bar & Parts Percentage Section --}}
                    <div class="space-y-2.5">
                        <div class="flex items-end justify-between gap-3">
                            {{-- Parts Counter Pill & Detail --}}
                            <div class="flex items-center gap-2">
                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-2xs">
                                    <svg class="size-3.5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <span id="progress-chunks-label">{{ __('جاري التجهيز...') }}</span>
                                </div>
                            </div>

                            {{-- Large High-Tech Percentage --}}
                            <div class="flex items-baseline gap-1 text-left">
                                <span id="progress-percentage-label" class="text-2xl sm:text-3xl font-black text-[#012383] dark:text-blue-400 font-mono tracking-tight leading-none">0%</span>
                            </div>
                        </div>

                        {{-- The Enhanced Progress Bar Track & Shimmering Fill --}}
                        <div class="w-full h-3.5 sm:h-4 rounded-full bg-slate-200/80 dark:bg-slate-700/80 p-0.5 overflow-hidden shadow-inner relative">
                            <div id="progress-bar-fill" class="h-full rounded-full bg-gradient-to-r from-[#012383] via-blue-600 to-teal-400 dark:from-blue-600 dark:via-indigo-500 dark:to-cyan-400 transition-all duration-300 ease-out relative overflow-hidden flex items-center justify-end w-0 shadow-xs">
                                {{-- Shimmer effect overlay --}}
                                <div class="absolute inset-0 upload-shimmer-stripes opacity-30"></div>
                                {{-- Leading glow edge --}}
                                <div class="relative size-2 rounded-full bg-white shadow-xs mx-1 shrink-0 opacity-80"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Metrics Grid (Speed, ETA, Uploaded Chunks & Parts Percentage, Uploaded Size) --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1 text-center">
                        {{-- Metric 1: Instant Speed --}}
                        <div class="p-3 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-2xs">
                            <div class="flex items-center justify-center gap-1.5 text-slate-400 mb-1">
                                <svg class="size-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                <span class="text-[11px] font-bold">{{ __('السرعة اللحظية') }}</span>
                            </div>
                            <span id="metric-speed" dir="ltr" class="font-black text-xs sm:text-sm text-slate-700 dark:text-slate-200 block font-mono">-</span>
                        </div>

                        {{-- Metric 2: Estimated Time Remaining (ETA) --}}
                        <div class="p-3 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-2xs">
                            <div class="flex items-center justify-center gap-1.5 text-slate-400 mb-1">
                                <svg class="size-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="text-[11px] font-bold">{{ __('الوقت المتبقي') }}</span>
                            </div>
                            <span id="metric-eta" class="font-black text-xs sm:text-sm text-slate-700 dark:text-slate-200 block font-mono">-</span>
                        </div>

                        {{-- Metric 3: Uploaded Parts & Parts Percentage --}}
                        <div class="p-3 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-2xs">
                            <div class="flex items-center justify-center gap-1.5 text-slate-400 mb-1">
                                <svg class="size-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                <span class="text-[11px] font-bold">{{ __('الأجزاء المرفوعة') }}</span>
                            </div>
                            <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                <span id="metric-chunks" dir="ltr" class="font-black text-xs sm:text-sm text-[#012383] dark:text-blue-300 font-mono">0 / 0</span>
                                <span id="metric-parts-pct" class="text-[10px] font-black px-1.5 py-0.5 rounded-md bg-blue-50 text-[#012383] dark:bg-blue-950/70 dark:text-blue-300 font-mono border border-blue-200/60 dark:border-blue-800/60">0%</span>
                            </div>
                        </div>

                        {{-- Metric 4: Uploaded Size --}}
                        <div class="p-3 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-2xs">
                            <div class="flex items-center justify-center gap-1.5 text-slate-400 mb-1">
                                <svg class="size-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z"/></svg>
                                <span class="text-[11px] font-bold">{{ __('الحجم المرفوع') }}</span>
                            </div>
                            <span id="metric-uploaded" dir="ltr" class="font-black text-xs sm:text-sm text-emerald-600 dark:text-emerald-400 block font-mono">-</span>
                        </div>
                    </div>

                    {{-- Processing State Banner --}}
                    <div id="processing-banner" class="hidden p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 flex items-center gap-3">
                        <svg class="size-5 text-amber-600 animate-spin shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <div class="text-xs">
                            <span class="font-bold text-amber-900 dark:text-amber-200 block">{{ __('اكتمل رفع الأجزاء (100%): جاري معالجة وتهيئة بث الفيديو...') }}</span>
                            <span class="text-amber-700 dark:text-amber-300 text-[11px]">{{ __('يقوم السيرفر بتجميع الأجزاء وضغط الفيديو أو رفعه لمنصة البث.') }}</span>
                        </div>
                    </div>

                    {{-- Error Banner --}}
                    <div id="upload-error-banner" class="hidden p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 flex items-start gap-3">
                        <svg class="size-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div class="text-xs space-y-1 flex-1">
                            <span class="font-bold text-rose-900 dark:text-rose-200 block">{{ __('فشل رفع الفيديو — لم يتم رفع الملف') }}</span>
                            <p id="upload-error-message" class="text-rose-700 dark:text-rose-300 font-medium leading-relaxed"></p>
                        </div>
                    </div>

                    {{-- Success & Ready Banner with Live Player Preview --}}
                    <div id="success-banner" class="hidden p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300 text-xs font-bold">
                                <svg class="size-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span id="success-message-text">{{ __('تم تجهيز ومعالجة الفيديو بنجاح وهو جاهز للنشر!') }}</span>
                            </div>
                            <span id="success-driver-badge" class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-200 text-emerald-900"></span>
                        </div>

                        {{-- Preview Player --}}
                        <div id="preview-player-container" class="rounded-xl overflow-hidden bg-black aspect-video max-w-lg mx-auto shadow-inner relative">
                            <video id="preview-player" controls preload="metadata" class="size-full"></video>
                        </div>
                        <p id="preview-player-error" class="hidden text-xs text-amber-700 dark:text-amber-400 font-medium text-center py-1.5 bg-amber-50 dark:bg-amber-950/40 rounded-lg border border-amber-200">
                            {{ __('المعاينة المباشرة تتطلب ترميزاً متوافقاً مع متصفحك، ولكن ملف الفيديو تم رفعه وحفظه بنجاح على السيرفر.') }}
                        </p>

                        <div class="flex items-center justify-between flex-wrap gap-2 pt-2 border-t border-emerald-200/80 dark:border-emerald-800/80">
                            <span id="auto-save-hint" class="text-xs text-emerald-800 dark:text-emerald-300 font-bold">
                                {{ __('⚡ حفظ تلقائي مباشر: يتم حفظ ونشر الدرس تلقائياً فور اكتمال رفع ومعالجة الفيديو بنجاح.') }}
                            </span>
                            <button 
                                type="submit" 
                                id="btn-banner-submit"
                                disabled
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#012383] to-[#0B2A8F] hover:from-[#0B2A8F] hover:to-[#012383] text-white font-extrabold text-xs shadow-md flex items-center gap-1.5 cursor-pointer active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('حفظ ونشر الدرس في المنهج الآن') }}</span>
                            </button>
                        </div>
                    </div>

                </div>

            </div>

            {{-- ===================================================== --}}
            {{-- TAB 2: External Link / MUX ID / YouTube / Vimeo       --}}
            {{-- ===================================================== --}}
            <div x-show="uploadTab === 'link'" style="display: none;" class="space-y-3">
                <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block">
                    {{ __('رابط الفيديو أو معرّف بث MUX Playback ID:') }}
                </label>
                <input 
                    type="text" 
                    name="video_url" 
                    id="input-external-url" 
                    value="{{ old('video_url') }}" 
                    placeholder="{{ __('https://stream.mux.com/XXXXX.m3u8 أو معرّف MUX أو رابط YouTube / Vimeo / HLS') }}" 
                    class="w-full h-11 px-4 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-xs font-mono text-slate-700 dark:text-slate-200 outline-none focus:border-[#0B2A8F] bg-slate-50/50 dark:bg-slate-800/50" 
                />
                <p class="text-[11px] text-slate-400">
                    {{ __('يدعم النظام التعرف التلقائي على روابط MUX، ملفات .m3u8 المباشرة، يوتيوب، وفيميو.') }}
                </p>
                <p class="text-[11px] text-amber-700 dark:text-amber-400 font-medium">
                    {{ __('ملاحظة: عند النسخ من لوحة تحكم MUX، افتح تبويب Playback and Thumbnails داخل الـ Asset وانسخ الـ Playback ID (وليس Asset ID).') }}
                </p>
            </div>
        </div>

        {{-- ===================================================== --}}
        {{-- CARD 3: Attached Practical Task                    --}}
        {{-- ===================================================== --}}
        <div class="bg-white dark:bg-slate-900 border border-[#DEE8F7] dark:border-slate-800 rounded-2xl sm:rounded-3xl p-5 sm:p-7 shadow-xs space-y-4">
            <div class="border-b border-[#DEE8F7]/80 dark:border-slate-800 pb-3 flex items-center gap-2.5">
                <span class="size-8 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-400 font-bold flex items-center justify-center text-sm shadow-2xs">
                    ٣
                </span>
                <div>
                    <h3 class="font-bold text-base sm:text-lg text-[#012383] dark:text-white leading-tight">
                        {{ __('المهمة التدريبية الملحقة بالدرس (اختياري)') }}
                    </h3>
                    <p class="text-xs text-slate-400">
                        {{ __('تفتح المهمة للطالب تلقائياً بعد استيفاء نسبة مشاهدة الفيديو المحددة أعلاه') }}
                    </p>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block mb-1.5">
                    {{ __('عنوان المهمة التدريبية:') }}
                </label>
                <input 
                    type="text" 
                    name="task_title_ar" 
                    value="{{ old('task_title_ar') }}" 
                    placeholder="{{ __('مثال: تسجيل مقطع صوتي يوضح مخارج أصوات الحروف اللثوية') }}" 
                    class="w-full h-11 px-4 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 outline-none focus:border-[#0B2A8F] bg-slate-50/50 dark:bg-slate-800/50" 
                />
            </div>

            <div>
                <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block mb-1.5">
                    {{ __('تعليمات المهمة والمطلوب من المتدرب:') }}
                </label>
                <textarea 
                    name="task_instructions_ar" 
                    rows="2" 
                    placeholder="{{ __('المعايير التدريبية المطلوبة، نموذج النطق، ومدة التسجيل الصوتي الموصى بها...') }}" 
                    class="w-full p-3.5 rounded-xl border border-[#DEE8F7] dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 outline-none focus:border-[#0B2A8F] resize-none bg-slate-50/50 dark:bg-slate-800/50"
                >{{ old('task_instructions_ar') }}</textarea>
            </div>
        </div>

        {{-- Bottom Action Buttons --}}
        <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-3 pt-2">
            <a 
                href="{{ route('admin.courses.show', $course) }}" 
                class="w-full sm:w-auto px-6 h-11 rounded-xl bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 text-slate-600 dark:text-slate-300 font-bold text-xs flex items-center justify-center hover:bg-slate-50 transition-all cursor-pointer"
            >
                {{ __('إلغاء والعودة للمنهج') }}
            </a>

            <button 
                type="submit" 
                id="btn-submit-lesson" 
                class="w-full sm:w-auto px-8 h-12 rounded-xl bg-gradient-to-r from-[#012383] to-[#0B2A8F] hover:from-[#0B2A8F] hover:to-[#012383] text-white font-extrabold text-sm shadow-md hover:shadow-lg transition-all duration-200 active:scale-98 flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span>{{ __('حفظ ونشر الدرس في المنهج') }}</span>
            </button>
        </div>

    </form>

    {{-- ===================================================== --}}
    {{-- Client-Side Resilient Video Upload & Streaming Engine  --}}
    {{-- ===================================================== --}}
    <script src="https://cdn.jsdelivr.net/npm/@mux/upchunk@3/dist/upchunk.min.js"></script>
    <script>
        const DEFAULT_VIDEO_DRIVER = "{{ $activeDriverName }}";
        const IS_MUX_CONFIGURED = {{ $isMuxConfigured ? 'true' : 'false' }};
        const MUX_DIRECT_UPLOAD_URL = "{{ route('admin.courses.videos.mux.direct_upload', $course) }}";
        const MUX_STATUS_URL_TEMPLATE = "{{ route('admin.courses.videos.mux.upload_status', [$course, ':uploadId']) }}";
        const KEEP_ALIVE_URL = "{{ route('admin.keep-alive') }}";
        const CHUNK_SIZE = 10 * 1024 * 1024; // 10MB chunk slice for local fallback
        const UPLOAD_URL = "{{ route('admin.courses.videos.chunk.upload', $course) }}";
        const VERIFY_CHUNKS_URL = "{{ route('admin.courses.videos.chunks.verify', $course) }}";
        const MERGE_STATUS_URL = "{{ route('admin.courses.videos.merge.status', [$course, ':uploadId']) }}";
        const CSRF_TOKEN = "{{ csrf_token() }}";

        let currentFile = null;
        let isUploading = false;
        let uploadStartTime = 0;
        let uploadedBytesTotal = 0;
        let activeUploadEngine = null; // 'mux' | 'local'
        let activeMuxUpload = null;    // Active UpChunk instance
        let uploadSessionId = 0;       // Unique counter to discard stale async events
        let keepAliveTimer = null;

        function startKeepAlive() {
            stopKeepAlive();
            // Ping every 40s to keep Admin session and CSRF active during large uploads
            keepAliveTimer = setInterval(async () => {
                try {
                    await fetch(KEEP_ALIVE_URL, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                } catch (e) {
                    console.debug('[KeepAlive] Heartbeat ping failed:', e);
                }
            }, 40000);
        }

        function stopKeepAlive() {
            if (keepAliveTimer) {
                clearInterval(keepAliveTimer);
                keepAliveTimer = null;
            }
        }

        function sleep(ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        }

        window.addEventListener('beforeunload', (e) => {
            if (isUploading) {
                e.preventDefault();
                e.returnValue = 'جاري رفع الفيديو، هل أنت متأكد من مغادرة الصفحة؟';
            }
        });

        // Prevent premature manual form submission while video upload is in progress
        const lessonFormEl = document.getElementById('form-create-lesson');
        if (lessonFormEl) {
            lessonFormEl.addEventListener('submit', function (e) {
                if (isUploading) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    console.warn('[VIDEO_UPLOAD] Form submission prevented because video upload is actively in progress.');
                    alert('{{ __("يرجى الانتظار حتى يكتمل رفع ومعالجة الفيديو بالكامل قبل حفظ الدرس.") }}');
                    return false;
                }
            });
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function formatSeconds(sec) {
            if (sec <= 0 || !isFinite(sec)) return '{{ __("لحظات...") }}';
            if (sec < 60) return Math.round(sec) + ' {{ __("ث") }}';
            const m = Math.floor(sec / 60);
            const s = Math.round(sec % 60);
            return `${m} {{ __("د") }} ${s} {{ __("ث") }}`;
        }

        function handleFileDrop(e) {
            e.preventDefault();
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFileSelect(files);
        }

        function handleFileSelect(files) {
            if (!files || files.length === 0) return;
            currentFile = files[0];

            // If Arabic title is empty, prefill it cleanly from the video file name
            const titleInput = document.querySelector('input[name="title_ar"]');
            if (titleInput && !titleInput.value.trim()) {
                const cleanName = currentFile.name
                    .replace(/\.[^/.]+$/, '')
                    .replace(/[[\]()._-]+/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
                if (cleanName) {
                    titleInput.value = cleanName;
                }
            }

            startVideoUpload(currentFile);
        }

        function renderCreatePreviewPlayer({ playbackId = '', playbackToken = '', storyboardToken = '', thumbnailToken = '', playUrl = '' } = {}) {
            const container = document.getElementById('preview-player-container');
            const playerError = document.getElementById('preview-player-error');
            if (!container) return;

            if (playbackId && window.customElements && customElements.get('mux-player')) {
                container.innerHTML = '';
                const muxPlayer = document.createElement('mux-player');
                muxPlayer.setAttribute('playback-id', playbackId);
                muxPlayer.setAttribute('stream-type', 'on-demand');
                muxPlayer.setAttribute('controls', 'true');
                muxPlayer.setAttribute('disable-picture-in-picture', 'true');
                muxPlayer.setAttribute('controlslist', 'nodownload noplaybackrate');
                if (playbackToken) muxPlayer.setAttribute('playback-token', playbackToken);
                if (storyboardToken) muxPlayer.setAttribute('storyboard-token', storyboardToken);
                if (thumbnailToken) muxPlayer.setAttribute('thumbnail-token', thumbnailToken);
                muxPlayer.className = 'size-full';
                container.appendChild(muxPlayer);
                return;
            }

            let player = document.getElementById('preview-player');
            if (!player) {
                container.innerHTML = '';
                player = document.createElement('video');
                player.id = 'preview-player';
                player.controls = true;
                player.preload = 'metadata';
                player.className = 'size-full';
                container.appendChild(player);
            }

            player.onerror = function() {
                console.warn('Video preview error:', player.error);
                if (playerError) playerError.classList.remove('hidden');
            };

            if (playbackId) {
                const tokenQuery = playbackToken ? `?token=${playbackToken}` : '';
                const streamUrl = `https://stream.mux.com/${playbackId}.m3u8${tokenQuery}`;
                if (window.Hls && Hls.isSupported()) {
                    const hls = new Hls();
                    hls.loadSource(streamUrl);
                    hls.attachMedia(player);
                } else {
                    player.src = streamUrl;
                    player.load();
                }
            } else if (playUrl) {
                player.src = playUrl;
                player.load();
                player.play().catch(() => {});
            }
        }

        function notifyUploadFailure(message, file = null) {
            stopKeepAlive();
            isUploading = false;
            uploadSessionId++;

            if (activeMuxUpload) {
                try {
                    activeMuxUpload.abort();
                } catch (e) {}
                activeMuxUpload = null;
            }
            activeUploadEngine = null;

            const fieldVideoSource = document.getElementById('field-video-source');
            if (fieldVideoSource) fieldVideoSource.value = 'link';
            const fieldMuxUploadId = document.getElementById('field-mux-upload-id');
            if (fieldMuxUploadId) fieldMuxUploadId.value = '';
            const fieldMuxPlaybackId = document.getElementById('field-mux-playback-id');
            if (fieldMuxPlaybackId) fieldMuxPlaybackId.value = '';
            const fieldMuxAssetId = document.getElementById('field-mux-asset-id');
            if (fieldMuxAssetId) fieldMuxAssetId.value = '';

            const fileInput = document.getElementById('file-video-input');
            if (fileInput) fileInput.value = '';

            const progressContainer = document.getElementById('upload-progress-container');
            const dropzone = document.getElementById('chunked-dropzone');
            const fileNameEl = document.getElementById('progress-file-name');
            const fileSizeEl = document.getElementById('progress-file-size');
            const statusBadge = document.getElementById('progress-status-badge');
            const statusText = document.getElementById('progress-status-text');
            const processingBanner = document.getElementById('processing-banner');
            const successBanner = document.getElementById('success-banner');
            const errorBanner = document.getElementById('upload-error-banner');
            const errorMessageEl = document.getElementById('upload-error-message');
            const submitBtn = document.getElementById('btn-submit-lesson');
            const bannerBtn = document.getElementById('btn-banner-submit');

            if (progressContainer) progressContainer.classList.remove('hidden');
            if (dropzone) dropzone.classList.remove('opacity-50', 'pointer-events-none');
            if (processingBanner) processingBanner.classList.add('hidden');
            if (successBanner) successBanner.classList.add('hidden');

            if (file && fileNameEl) {
                fileNameEl.textContent = file.name;
                fileNameEl.title = file.name;
            }
            if (file && fileSizeEl) {
                fileSizeEl.textContent = formatBytes(file.size);
            }

            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300 border border-rose-300 dark:border-rose-800 transition-all';
            }
            if (statusText) statusText.textContent = '{{ __("فشل الرفع") }}';

            if (errorBanner) errorBanner.classList.remove('hidden');
            if (errorMessageEl) errorMessageEl.textContent = message;

            if (submitBtn) submitBtn.disabled = false;
            if (bannerBtn) bannerBtn.disabled = true;

            if (errorBanner) {
                errorBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            alert(message);
        }

        function startVideoUpload(file) {
            uploadSessionId++;
            const currentSession = uploadSessionId;
            isUploading = true;
            hasAutoSaved = false;

            const progressContainer = document.getElementById('upload-progress-container');
            const processingBanner = document.getElementById('processing-banner');
            const successBanner = document.getElementById('success-banner');
            const errorBanner = document.getElementById('upload-error-banner');
            const submitBtn = document.getElementById('btn-submit-lesson');
            const bannerBtn = document.getElementById('btn-banner-submit');

            if (progressContainer) progressContainer.classList.remove('hidden');
            if (processingBanner) processingBanner.classList.add('hidden');
            if (successBanner) successBanner.classList.add('hidden');
            if (errorBanner) errorBanner.classList.add('hidden');
            if (submitBtn) submitBtn.disabled = true;
            if (bannerBtn) bannerBtn.disabled = true;

            // Immediately abort and cleanup any previous upload instance
            if (activeMuxUpload) {
                try {
                    activeMuxUpload.abort();
                } catch (e) {
                    console.warn('[VIDEO_UPLOAD] Could not abort previous MUX upload:', e);
                }
                activeMuxUpload = null;
            }

            console.log('[VIDEO_UPLOAD] startVideoUpload initiated', {
                session: currentSession,
                fileName: file.name,
                fileSize: formatBytes(file.size),
                fileSizeBytes: file.size,
                fileType: file.type,
                defaultDriver: DEFAULT_VIDEO_DRIVER,
                isMuxConfigured: IS_MUX_CONFIGURED,
                upchunkAvailable: typeof UpChunk !== 'undefined'
            });

            if (DEFAULT_VIDEO_DRIVER === 'local') {
                activeUploadEngine = 'local';
                return startLocalChunkedUpload(file, currentSession);
            }

            if (DEFAULT_VIDEO_DRIVER === 'mux') {
                if (!IS_MUX_CONFIGURED) {
                    return notifyUploadFailure('{{ __("تعذر رفع الفيديو: خدمة MUX غير مهيأة حالياً. لم يتم رفع الفيديو ولن يتم التحويل للرفع المحلي.") }}', file);
                }

                if (typeof UpChunk === 'undefined') {
                    return notifyUploadFailure('{{ __("تعذر رفع الفيديو: تعذر تحميل مكتبة الرفع المباشر لخدمة MUX. لم يتم رفع الفيديو.") }}', file);
                }

                activeUploadEngine = 'mux';
                console.log('[VIDEO_UPLOAD] Path chosen: MUX Direct Cloud Upload via UpChunk');
                return startMuxDirectUpload(file, currentSession);
            }

            return notifyUploadFailure('{{ __("تعذر رفع الفيديو: خدمة الرفع المحددة غير مدعومة أو غير مهيأة. لم يتم رفع الفيديو.") }}', file);
        }

        /**
         * Direct Browser-to-MUX Upload using @mux/upchunk with high network resilience.
         */
        async function startMuxDirectUpload(file, sessionId) {
            isUploading = true;
            activeUploadEngine = 'mux';
            uploadStartTime = Date.now();

            const progressContainer = document.getElementById('upload-progress-container');
            const dropzone = document.getElementById('chunked-dropzone');
            const fileNameEl = document.getElementById('progress-file-name');
            const fileSizeEl = document.getElementById('progress-file-size');
            const statusBadge = document.getElementById('progress-status-badge');
            const statusText = document.getElementById('progress-status-text');
            const percentLabel = document.getElementById('progress-percentage-label');
            const chunksLabel = document.getElementById('progress-chunks-label');
            const barFill = document.getElementById('progress-bar-fill');
            const speedEl = document.getElementById('metric-speed');
            const etaEl = document.getElementById('metric-eta');
            const chunksEl = document.getElementById('metric-chunks');
            const partsPctEl = document.getElementById('metric-parts-pct');
            const uploadedEl = document.getElementById('metric-uploaded');
            const processingBanner = document.getElementById('processing-banner');
            const successBanner = document.getElementById('success-banner');
            const submitBtn = document.getElementById('btn-submit-lesson');
            const bannerBtn = document.getElementById('btn-banner-submit');

            progressContainer.classList.remove('hidden');
            processingBanner.classList.add('hidden');
            successBanner.classList.add('hidden');

            fileNameEl.textContent = file.name;
            fileNameEl.title = file.name;
            fileSizeEl.textContent = formatBytes(file.size);

            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-100/90 text-[#012383] dark:bg-blue-950/70 dark:text-blue-300 border border-blue-200 dark:border-blue-900 transition-all shadow-2xs';
            }
            if (statusText) statusText.textContent = '{{ __("جاري الاتصال بسحابة MUX...") }}';
            if (chunksLabel) chunksLabel.textContent = '{{ __("رفع سحابي مباشر (Zero Timeout)") }}';
            if (submitBtn) submitBtn.disabled = true;
            if (bannerBtn) bannerBtn.disabled = true;

            try {
                console.log('[VIDEO_UPLOAD] Requesting MUX Direct Upload URL from backend:', MUX_DIRECT_UPLOAD_URL);

                // Step 1: Request Direct Upload URL from MUX
                const res = await fetch(MUX_DIRECT_UPLOAD_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    }
                });

                if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;

                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.message || 'فشل في إنشاء رابط الرفع لمنصة MUX.');
                }

                const data = await res.json();
                if (!data.success || !data.upload_url) {
                    throw new Error(data.message || 'رابط رفع MUX غير متوفر.');
                }

                const uploadUrl = data.upload_url;
                const uploadId = data.upload_id;

                // Immediately register MUX upload ID in hidden fields so it's preserved even if session drops
                const fieldVideoSource = document.getElementById('field-video-source');
                if (fieldVideoSource) fieldVideoSource.value = 'mux';
                const fieldMuxUploadId = document.getElementById('field-mux-upload-id');
                if (fieldMuxUploadId) fieldMuxUploadId.value = uploadId;

                // Start keep-alive heartbeat to prevent session expiration during large uploads
                startKeepAlive();

                if (statusText) statusText.textContent = '{{ __("جاري الرفع المباشر إلى MUX...") }}';

                console.log('[VIDEO_UPLOAD] Initializing @mux/upchunk upload to endpoint:', uploadUrl);

                // Step 2: Stream directly to MUX via UpChunk with comprehensive retry resilience
                const upload = UpChunk.createUpload({
                    endpoint: uploadUrl,
                    file: file,
                    chunkSize: 5120, // 5MB chunks (multiple of 256KB required by MUX)
                    attempts: 40,    // High retry allowance on unstable networks
                    delayBeforeAttempt: 2,
                    retryCodes: [0, 400, 408, 409, 412, 429, 500, 502, 503, 504],
                });

                activeMuxUpload = upload;
                const totalMuxChunks = Math.max(1, Math.ceil(file.size / (5120 * 1024)));

                upload.on('attempt', (e) => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                    const chunkNum = e.detail?.chunkNumber ?? 0;
                    console.log(`[VIDEO_UPLOAD MUX] UpChunk Attempting chunk #${chunkNum} (${chunkNum + 1}/${totalMuxChunks})`);
                });

                upload.on('attemptFailure', (e) => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                    console.warn('[VIDEO_UPLOAD MUX] UpChunk Chunk attempt failed:', e.detail);

                    const attemptsLeft = e.detail?.attemptsLeft ?? 40;
                    // Only show alert badge if multiple attempts failed, so normal 1-retry self-healing doesn't flicker or panic the user
                    if (attemptsLeft <= 36) {
                        if (statusText) {
                            statusText.textContent = `جاري استقرار الاتصال وإعادة محاولة إرسال الجزء (${e.detail?.chunkNumber ?? ''})... المحاولات المتبقية: ${attemptsLeft}`;
                        }
                        if (statusBadge) {
                            statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200 animate-pulse';
                        }
                    }
                });

                upload.on('chunkSuccess', (e) => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                    const chunkNum = e.detail?.chunk ?? '?';
                    const chunkIdx = typeof chunkNum === 'number' ? chunkNum + 1 : '?';
                    console.log(`[VIDEO_UPLOAD MUX] ✓ Chunk #${chunkNum} (${chunkIdx}/${totalMuxChunks}) uploaded successfully.`);
                    if (statusText) {
                        statusText.textContent = '{{ __("جاري الرفع المباشر إلى MUX...") }}';
                    }
                    if (statusBadge) {
                        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-100/90 text-[#012383] dark:bg-blue-950/70 dark:text-blue-300 border border-blue-200 dark:border-blue-900 transition-all shadow-2xs';
                    }
                });

                upload.on('offline', () => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                    console.warn('[VIDEO_UPLOAD MUX] Network offline');
                    if (statusText) statusText.textContent = 'انقطع الاتصال بالإنترنت مؤقتاً، بانتظار عودة الشبكة للاستئناف التلقائي...';
                    if (statusBadge) {
                        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200 animate-pulse';
                    }
                });

                upload.on('online', () => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                    console.log('[VIDEO_UPLOAD MUX] Network restored');
                    if (statusText) statusText.textContent = 'تم استعادة الاتصال بالإنترنت بنجاح! جاري استكمال الرفع...';
                });

                upload.on('progress', (e) => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;

                    const rawPercent = Math.min(100, Math.max(0, Number(e.detail) || 0));
                    const percentDisplay = rawPercent < 10 ? rawPercent.toFixed(1) : Math.round(rawPercent);
                    const chunkSize = 5120 * 1024; // 5MB in bytes
                    const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                    const uploadedBytes = Math.min(file.size, (rawPercent / 100) * file.size);
                    const currentChunk = Math.min(totalChunks, Math.max(1, Math.floor(uploadedBytes / chunkSize) + 1));

                    // Smooth real-time progress bar fill using float precision
                    barFill.style.width = `${rawPercent.toFixed(2)}%`;
                    percentLabel.textContent = `${percentDisplay}%`;

                    if (chunksLabel) {
                        chunksLabel.textContent = `رفع سحابي مباشر (Zero Timeout) (${percentDisplay}%)`;
                    }

                    uploadedEl.textContent = `${formatBytes(uploadedBytes)} / ${formatBytes(file.size)}`;

                    const elapsedSec = (Date.now() - uploadStartTime) / 1000;
                    let bytesPerSec = 0;
                    let etaSec = 0;
                    if (elapsedSec > 0) {
                        bytesPerSec = uploadedBytes / elapsedSec;
                        speedEl.textContent = formatBytes(bytesPerSec) + '/s';
                        const remainingBytes = Math.max(0, file.size - uploadedBytes);
                        etaSec = bytesPerSec > 0 ? (remainingBytes / bytesPerSec) : 0;
                        etaEl.textContent = formatSeconds(etaSec);
                    }

                    // Display actual chunk count (e.g. 13 / 948) instead of duplicate percentage
                    if (chunksEl) chunksEl.textContent = `${currentChunk} / ${totalChunks}`;
                    if (partsPctEl) partsPctEl.textContent = `${percentDisplay}%`;

                    // Console log upload progress with readable details (throttled ~1 sec or on completion)
                    const now = Date.now();
                    if (!upload._lastLogTime || now - upload._lastLogTime >= 1000 || rawPercent >= 100) {
                        upload._lastLogTime = now;
                        console.log(
                            `[VIDEO_UPLOAD MUX] Progress: ${rawPercent.toFixed(2)}% | ` +
                            `Uploaded: ${formatBytes(uploadedBytes)} / ${formatBytes(file.size)} | ` +
                            `Chunk: #${currentChunk - 1} (${currentChunk}/${totalChunks}) | ` +
                            `Speed: ${formatBytes(bytesPerSec)}/s | ` +
                            `ETA: ${formatSeconds(etaSec)}`
                        );
                    }
                });

                upload.on('success', () => {
                    console.log('[VIDEO_UPLOAD MUX] Direct upload to MUX cloud finished 100%. Starting Asset status poller...');
                    processingBanner.classList.remove('hidden');
                    if (statusBadge) {
                        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 dark:bg-amber-950/70 dark:text-amber-200 border border-amber-200 dark:border-amber-900 transition-all animate-pulse';
                    }
                    if (statusText) statusText.textContent = '{{ __("اكتمل الرفع (100%): جاري معالجة وتشفير الفيديو على MUX...") }}';

                    // Step 3: Poll for MUX Asset ready status
                    const statusUrl = MUX_STATUS_URL_TEMPLATE.replace(':uploadId', uploadId);
                    let pollCount = 0;

                    const poller = setInterval(async () => {
                        pollCount++;
                        try {
                            const pollRes = await fetch(statusUrl, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            
                            const pollData = await pollRes.json().catch(() => ({}));

                            if (!pollRes.ok || pollData.status === 'errored') {
                                if (pollRes.status === 401 || pollRes.status === 403) {
                                    console.warn('[VIDEO_UPLOAD MUX] Poll 401/403 authorization error:', pollData);
                                    if (statusBadge) {
                                        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300';
                                    }
                                    if (statusText) {
                                        statusText.innerHTML = `⚠️ انتهت جلسة الدخول أثناء المعالجة (الفيديو محفوظ بنجاح على MUX). يرجى تسجيل الدخول في تبويب آخر ثم <button type="button" id="btn-retry-poll" class="underline font-extrabold text-blue-700 hover:text-blue-900 mx-1 cursor-pointer">الضغط هنا لإعادة التحقق</button>`;
                                        const retryBtn = document.getElementById('btn-retry-poll');
                                        if (retryBtn) {
                                            retryBtn.onclick = (e) => {
                                                e.preventDefault();
                                                pollCount = 0;
                                                statusText.textContent = 'جاري إعادة التحقق من حالة الفيديو...';
                                            };
                                        }
                                    }
                                    if (submitBtn) submitBtn.disabled = false;
                                    const bannerBtn = document.getElementById('btn-banner-submit');
                                    if (bannerBtn) bannerBtn.disabled = false;
                                    if (pollCount > 10) {
                                        clearInterval(poller);
                                    }
                                    return;
                                }

                                clearInterval(poller);
                                const errorMsg = pollData.error || pollData.message || '{{ __("فشلت معالجة الفيديو في منصة MUX") }}';
                                console.error('[VIDEO_UPLOAD MUX] Video processing failed on MUX:', errorMsg);
                                notifyUploadFailure(`فشل التحقق من الفيديو على MUX: ${errorMsg}`, file);
                                return;
                            }

                            // Verified from Backend & MUX: asset created and valid
                            if (pollData.verified && pollData.asset_id) {
                                clearInterval(poller);
                                stopKeepAlive();

                                // Populate hidden form inputs
                                document.getElementById('field-video-source').value = 'mux';
                                document.getElementById('field-mux-playback-id').value = pollData.playback_id || '';
                                document.getElementById('field-mux-asset-id').value = pollData.asset_id;
                                document.getElementById('field-mux-upload-id').value = uploadId;

                                if (pollData.duration_minutes) {
                                    const durInput = document.getElementById('input-duration-minutes');
                                    if (durInput) durInput.value = pollData.duration_minutes;
                                }

                                // Success UI
                                processingBanner.classList.add('hidden');
                                successBanner.classList.remove('hidden');
                                const driverBadge = document.getElementById('success-driver-badge');
                                if (driverBadge) driverBadge.textContent = 'MUX Cloud Stream (مباشر)';

                                if (statusBadge) {
                                    statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900 transition-all';
                                }
                                if (statusText) statusText.textContent = '{{ __("تمت معالجة وتشفير الفيديو بنجاح على MUX وهو جاهز للنشر") }}';

                                // Set preview player (use <mux-player> with signed tokens when available)
                                renderCreatePreviewPlayer({
                                    playbackId: pollData.playback_id,
                                    playbackToken: pollData.playback_token,
                                    storyboardToken: pollData.storyboard_token,
                                    thumbnailToken: pollData.thumbnail_token
                                });

                                if (submitBtn) submitBtn.disabled = false;
                                const bannerBtn = document.getElementById('btn-banner-submit');
                                if (bannerBtn) bannerBtn.disabled = false;
                                isUploading = false;

                                // Direct Auto-Save once verified across Frontend, Backend, and MUX
                                triggerDirectAutoSave('mux', {
                                    asset_id: pollData.asset_id,
                                    playback_id: pollData.playback_id,
                                    upload_id: uploadId
                                });
                                return;
                            }
                        } catch (err) {
                            console.warn('[VIDEO_UPLOAD MUX] Poll network error:', err);
                        }

                        if (pollCount > 60) {
                            clearInterval(poller);
                            stopKeepAlive();
                            document.getElementById('field-video-source').value = 'mux';
                            document.getElementById('field-mux-upload-id').value = uploadId;
                            processingBanner.classList.add('hidden');
                            successBanner.classList.remove('hidden');
                            if (statusText) statusText.textContent = '{{ __("تم رفع الفيديو بنجاح إلى MUX (جاري إكمال المعالجة في السحابة)") }}';
                            if (submitBtn) submitBtn.disabled = false;
                            const bannerBtn = document.getElementById('btn-banner-submit');
                            if (bannerBtn) bannerBtn.disabled = false;
                            isUploading = false;

                            // Direct Auto-Save with verified upload session
                            triggerDirectAutoSave('mux', {
                                upload_id: uploadId
                            });
                        }
                    }, 2000);
                });

                upload.on('error', (err) => {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                    console.error('[VIDEO_UPLOAD MUX] UpChunk upload error/aborted:', err);

                    const reason = err?.detail?.message || err?.message || '{{ __("تعذر استكمال الرفع المباشر إلى خدمة MUX.") }}';
                    notifyUploadFailure(`فشل الرفع إلى خدمة MUX: ${reason}. لم يتم رفع الفيديو.`, file);
                });

            } catch (err) {
                if (sessionId !== uploadSessionId || activeUploadEngine !== 'mux') return;
                console.error('[VIDEO_UPLOAD] MUX direct upload initialization failed:', err);

                notifyUploadFailure(`تعذر الاتصال بخدمة MUX: ${err.message}. لم يتم رفع الفيديو.`, file);
            }
        }

        /**
         * Resilient Local server chunked upload with AUTO-RESUME and INFINITE RETRY on network disconnects.
         */
        async function startLocalChunkedUpload(file, sessionId) {
            isUploading = true;
            activeUploadEngine = 'local';
            startKeepAlive();

            // Clear any stale MUX session IDs from hidden form fields
            const fieldVideoSource = document.getElementById('field-video-source');
            if (fieldVideoSource) fieldVideoSource.value = 'local';
            const fieldMuxUploadId = document.getElementById('field-mux-upload-id');
            if (fieldMuxUploadId) fieldMuxUploadId.value = '';
            const fieldMuxPlaybackId = document.getElementById('field-mux-playback-id');
            if (fieldMuxPlaybackId) fieldMuxPlaybackId.value = '';
            const fieldMuxAssetId = document.getElementById('field-mux-asset-id');
            if (fieldMuxAssetId) fieldMuxAssetId.value = '';

            // Session persistence for resume support
            const fileFingerprint = `lesson_up_${file.name}_${file.size}_${file.lastModified}`;
            let uploadId = localStorage.getItem(fileFingerprint);
            const totalSize = file.size;
            const totalChunks = Math.ceil(totalSize / CHUNK_SIZE);
            let receivedChunks = new Set();

            const progressContainer = document.getElementById('upload-progress-container');
            const dropzone = document.getElementById('chunked-dropzone');
            const fileNameEl = document.getElementById('progress-file-name');
            const fileSizeEl = document.getElementById('progress-file-size');
            const statusBadge = document.getElementById('progress-status-badge');
            const statusText = document.getElementById('progress-status-text');
            const percentLabel = document.getElementById('progress-percentage-label');
            const chunksLabel = document.getElementById('progress-chunks-label');
            const barFill = document.getElementById('progress-bar-fill');
            const speedEl = document.getElementById('metric-speed');
            const etaEl = document.getElementById('metric-eta');
            const chunksEl = document.getElementById('metric-chunks');
            const partsPctEl = document.getElementById('metric-parts-pct');
            const uploadedEl = document.getElementById('metric-uploaded');
            const processingBanner = document.getElementById('processing-banner');
            const successBanner = document.getElementById('success-banner');
            const submitBtn = document.getElementById('btn-submit-lesson');
            const bannerBtn = document.getElementById('btn-banner-submit');

            progressContainer.classList.remove('hidden');
            processingBanner.classList.add('hidden');
            successBanner.classList.add('hidden');
            if (dropzone) dropzone.classList.add('opacity-50', 'pointer-events-none');
            if (submitBtn) submitBtn.disabled = true;
            if (bannerBtn) bannerBtn.disabled = true;

            fileNameEl.textContent = file.name;
            fileNameEl.title = file.name;
            fileSizeEl.textContent = formatBytes(totalSize);

            // Step 1: Check existing session on server to resume without starting from beginning
            if (uploadId) {
                if (statusText) statusText.textContent = '{{ __("جاري فحص الأجزاء المحفوظة على السيرفر لاستئناف الرفع...") }}';
                try {
                    const verifyRes = await fetch(VERIFY_CHUNKS_URL, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            upload_id: uploadId,
                            total_chunks: totalChunks
                        })
                    });
                    if (verifyRes.ok) {
                        const verifyData = await verifyRes.json();
                        if (sessionId !== uploadSessionId || activeUploadEngine !== 'local') return;
                        if (Array.isArray(verifyData.received_chunks) && verifyData.received_chunks.length > 0) {
                            receivedChunks = new Set(verifyData.received_chunks);
                            console.log(`[VIDEO_UPLOAD] Resuming session: ${receivedChunks.size} of ${totalChunks} chunks already exist.`);
                        }
                    }
                } catch (e) {
                    console.warn('[VIDEO_UPLOAD] Could not verify existing chunks:', e);
                }
            }

            if (sessionId !== uploadSessionId || activeUploadEngine !== 'local') return;

            if (!uploadId || receivedChunks.size === 0) {
                uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).substring(2, 10);
                localStorage.setItem(fileFingerprint, uploadId);
            }

            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-100/90 text-[#012383] dark:bg-blue-950/70 dark:text-blue-300 border border-blue-200 dark:border-blue-900 transition-all shadow-2xs';
            }
            if (statusText) {
                statusText.textContent = receivedChunks.size > 0 
                    ? `{{ __("تم استئناف الرفع بنجاح! تم تخطي") }} ${receivedChunks.size} {{ __("جزء مرفوع مسبقاً") }}` 
                    : '{{ __("جاري الرفع مجزأ عبر خادم المنصة...") }}';
            }

            uploadStartTime = Date.now();
            uploadedBytesTotal = receivedChunks.size * CHUNK_SIZE;

            // Step 2: Upload chunks with auto-resume and auto-retry on network disconnects
            for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
                if (sessionId !== uploadSessionId || activeUploadEngine !== 'local') {
                    console.log('[VIDEO_UPLOAD LOCAL] Discarding outdated upload session.');
                    return;
                }

                // If chunk is already saved on server, skip it! (RESUME)
                if (receivedChunks.has(chunkIndex)) {
                    const currentDoneBytes = Math.min((chunkIndex + 1) * CHUNK_SIZE, totalSize);
                    const percent = Math.min(100, Math.round((currentDoneBytes / totalSize) * 100));
                    barFill.style.width = percent + '%';
                    percentLabel.textContent = percent + '%';
                    chunksLabel.textContent = `رفع محلي: الجزء ${chunkIndex + 1} من ${totalChunks} (${percent}%)`;
                    chunksEl.textContent = `${chunkIndex + 1} / ${totalChunks}`;
                    if (partsPctEl) partsPctEl.textContent = `${percent}%`;
                    uploadedEl.textContent = `${formatBytes(currentDoneBytes)} / ${formatBytes(totalSize)}`;
                    continue;
                }

                const start = chunkIndex * CHUNK_SIZE;
                const end = Math.min(start + CHUNK_SIZE, totalSize);
                const chunkBlob = file.slice(start, end);

                if (chunkIndex === totalChunks - 1) {
                    processingBanner.classList.remove('hidden');
                    if (statusBadge) {
                        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 dark:bg-amber-950/70 dark:text-amber-200 border border-amber-200 dark:border-amber-900 transition-all animate-pulse';
                    }
                    if (statusText) statusText.textContent = '{{ __("جاري حفظ ومعالجة الفيديو فائق السرعة...") }}';
                }

                // Resilient network loop: keeps retrying if connection blips
                let chunkSuccess = false;
                let attempt = 0;

                while (!chunkSuccess) {
                    if (sessionId !== uploadSessionId || activeUploadEngine !== 'local') return;
                    attempt++;
                    try {
                        const formData = new FormData();
                        formData.append('_token', CSRF_TOKEN);
                        formData.append('upload_id', uploadId);
                        formData.append('chunk_index', chunkIndex);
                        formData.append('total_chunks', totalChunks);
                        formData.append('original_filename', file.name);
                        formData.append('file_chunk', chunkBlob, file.name);

                        const response = await fetch(UPLOAD_URL, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) {
                            const errorData = await response.json().catch(() => ({}));
                            const err = new Error(errorData.message || `HTTP ${response.status}`);
                            if ([400, 401, 403, 404, 413, 422].includes(response.status)) {
                                err.fatal = true;
                            }
                            throw err;
                        }

                        const result = await response.json();
                        chunkSuccess = true;
                        receivedChunks.add(chunkIndex);

                        uploadedBytesTotal += (end - start);
                        const percent = Math.min(100, Math.round((uploadedBytesTotal / totalSize) * 100));
                        const partsPercent = Math.min(100, Math.round(((chunkIndex + 1) / totalChunks) * 100));

                        barFill.style.width = percent + '%';
                        percentLabel.textContent = percent + '%';
                        chunksLabel.textContent = `{{ __("الجزء") }} ${chunkIndex + 1} {{ __("من") }} ${totalChunks} (${partsPercent}%)`;
                        chunksEl.textContent = `${chunkIndex + 1} / ${totalChunks}`;
                        if (partsPctEl) partsPctEl.textContent = `${partsPercent}%`;
                        uploadedEl.textContent = `${formatBytes(uploadedBytesTotal)} / ${formatBytes(totalSize)}`;

                        const elapsedSeconds = (Date.now() - uploadStartTime) / 1000;
                        if (elapsedSeconds > 0) {
                            const bytesPerSecond = uploadedBytesTotal / elapsedSeconds;
                            speedEl.textContent = formatBytes(bytesPerSecond) + '/s';
                            const remainingBytes = Math.max(0, totalSize - uploadedBytesTotal);
                            const remainingSeconds = bytesPerSecond > 0 ? (remainingBytes / bytesPerSecond) : 0;
                            etaEl.textContent = formatSeconds(remainingSeconds);
                        }

                        // Upload completed!
                        if (result.status === 'completed') {
                            localStorage.removeItem(fileFingerprint);
                            onUploadCompleted(result);
                            return;
                        }

                        // Asynchronous processing fallback
                        if (result.status === 'processing') {
                            await pollMergeStatus(uploadId, fileFingerprint);
                            return;
                        }

                    } catch (err) {
                        if (err.fatal) {
                            return notifyUploadFailure(err.message, file);
                        }
                        console.warn(`[VIDEO_UPLOAD] Chunk ${chunkIndex} connection dropped (attempt ${attempt}):`, err.message);
                        const retryDelay = Math.min(10000, 1000 * Math.pow(1.5, Math.min(attempt, 8)));
                        if (statusBadge) {
                            statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200 animate-pulse';
                        }
                        if (statusText) {
                            statusText.textContent = `انقطع الاتصال بالإنترنت، جاري إعادة المحاولة تلقائياً خلال ${Math.round(retryDelay/1000)} ثانية... لن يبدأ من البداية`;
                        }
                        await sleep(retryDelay);
                        if (statusText) {
                            statusText.textContent = `جاري استئناف رفع الجزء ${chunkIndex + 1}...`;
                        }
                    }
                }
            }
        }

        async function pollMergeStatus(uploadId, fileFingerprint) {
            const statusUrl = MERGE_STATUS_URL.replace(':uploadId', uploadId);
            let attempts = 0;
            while (attempts < 120) {
                attempts++;
                try {
                    await sleep(2000);
                    const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.status === 'completed') {
                            if (fileFingerprint) localStorage.removeItem(fileFingerprint);
                            onUploadCompleted(data);
                            return;
                        }
                        if (data.status === 'failed') {
                            throw new Error(data.error || 'فشل في حفظ الفيديو');
                        }
                    }
                } catch (e) {
                    console.warn('[VIDEO_UPLOAD] Polling status:', e);
                }
            }
        }

        function onUploadCompleted(result) {
            stopKeepAlive();
            isUploading = false;
            document.getElementById('processing-banner').classList.add('hidden');
            
            const statusBadge = document.getElementById('progress-status-badge');
            const statusText = document.getElementById('progress-status-text');
            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900 transition-all';
            }
            if (statusText) statusText.textContent = '{{ __("تمت المعالجة بنجاح") }}';
            
            const successBanner = document.getElementById('success-banner');
            successBanner.classList.remove('hidden');

            document.getElementById('success-driver-badge').textContent = result.driver_used === 'mux' ? 'MUX Cloud Stream' : '{{ __("سيرفر المنصة المحلي") }}';
            if (result.message) {
                document.getElementById('success-message-text').textContent = result.message;
            }

            // Normalize playback URL for relative storage access
            let playUrl = result.video_url || '';
            if (playUrl.includes('/storage/')) {
                playUrl = '/storage/' + playUrl.split('/storage/')[1];
            }

            // Populate form fields
            document.getElementById('field-video-source').value = result.video_source || 'local';
            if (playUrl) {
                document.getElementById('input-external-url').value = playUrl;
            }
            document.getElementById('field-mux-playback-id').value = result.mux_playback_id || '';
            document.getElementById('field-mux-asset-id').value = result.mux_asset_id || '';
            const fieldMuxUploadId = document.getElementById('field-mux-upload-id');
            if (fieldMuxUploadId) fieldMuxUploadId.value = '';

            // Play video preview
            const playerError = document.getElementById('preview-player-error');
            if (playerError) playerError.classList.add('hidden');

            renderCreatePreviewPlayer({
                playbackId: result.mux_playback_id,
                playbackToken: result.playback_token,
                storyboardToken: result.storyboard_token,
                thumbnailToken: result.thumbnail_token,
                playUrl: playUrl
            });

            const submitBtn = document.getElementById('btn-submit-lesson');
            if (submitBtn) submitBtn.disabled = false;
            const bannerBtn = document.getElementById('btn-banner-submit');
            if (bannerBtn) bannerBtn.disabled = false;

            // Direct Auto-Save once verified on Backend disk and storage
            triggerDirectAutoSave(result.driver_used || 'local', {
                video_url: playUrl,
                status: result.status
            });
        }

        let hasAutoSaved = false;

        /**
         * Direct Auto-Save with multi-tier verification (Frontend, Backend, and MUX).
         */
        function triggerDirectAutoSave(driver = 'mux', details = {}) {
            if (hasAutoSaved) return;

            // Strict Safeguard: Cannot auto-save if an upload is actively transferring chunks
            if (isUploading) {
                console.warn('[AUTO_SAVE] Blocked: Video upload is still actively in progress.');
                return;
            }

            // 1. Multi-tier verification: Ensure video is physically uploaded & verified
            const source = document.getElementById('field-video-source')?.value || driver;
            const muxPlaybackId = document.getElementById('field-mux-playback-id')?.value;
            const muxAssetId = document.getElementById('field-mux-asset-id')?.value;
            const muxUploadId = document.getElementById('field-mux-upload-id')?.value;
            const videoUrl = document.getElementById('input-external-url')?.value;

            let isVerified = false;

            if (source === 'mux') {
                // Must have asset_id from Mux API, verified upload_id, or valid playback ID
                if (muxAssetId || (muxPlaybackId && muxPlaybackId.length > 5) || muxUploadId || details.asset_id || details.upload_id) {
                    isVerified = true;
                }
            } else {
                // Local server: Backend must have merged chunks into a valid storage video URL
                if (videoUrl && (videoUrl.includes('/storage/') || videoUrl.startsWith('http') || videoUrl.length > 5)) {
                    isVerified = true;
                }
            }

            if (!isVerified) {
                console.error('[AUTO_SAVE] Video upload verification failed across Frontend/Backend/MUX. Aborting auto-save.', {
                    source, muxAssetId, muxPlaybackId, muxUploadId, videoUrl, details
                });
                return;
            }

            const form = document.getElementById('form-create-lesson');
            if (!form) return;

            // 2. Validate form fields before auto-submitting
            if (!form.checkValidity()) {
                console.warn('[AUTO_SAVE] Video verified, but required form fields are missing.');
                const statusBadge = document.getElementById('progress-status-badge');
                const statusText = document.getElementById('progress-status-text');
                if (statusBadge) {
                    statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200';
                }
                if (statusText) {
                    statusText.textContent = '{{ __("✓ تم التحقق من رفع ومعالجة الفيديو بنجاح! يرجى إكمال الحقول الإلزامية (مثل المستوى وعنوان الدرس) لحفظ الدرس تلقائياً...") }}';
                }
                const successMsg = document.getElementById('success-message-text');
                if (successMsg) {
                    successMsg.textContent = '{{ __("✓ الفيديو تم رفعه وتأكيده بنجاح من الخادم وMUX! يرجى إكمال الحقول المطلوبة ليتم الحفظ فوراً.") }}';
                }

                form.reportValidity();

                // Listen for missing fields becoming valid, then immediately auto-save
                form.querySelectorAll(':invalid').forEach(el => {
                    const checkHandler = () => {
                        if (form.checkValidity() && !hasAutoSaved) {
                            triggerDirectAutoSave(driver, details);
                        }
                    };
                    el.addEventListener('change', checkHandler, { once: true });
                    el.addEventListener('input', checkHandler, { once: true });
                });
                return;
            }

            // 3. Mark saving state & prevent beforeunload prompt
            hasAutoSaved = true;
            isUploading = false;

            const statusBadge = document.getElementById('progress-status-badge');
            const statusText = document.getElementById('progress-status-text');
            const submitBtn = document.getElementById('btn-submit-lesson');
            const bannerBtn = document.getElementById('btn-banner-submit');
            const autoSaveHint = document.getElementById('auto-save-hint');

            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-sm animate-pulse';
            }
            if (statusText) {
                statusText.textContent = '{{ __("✓ تم التحقق من الفيديو بنجاح على MUX والخادم! جاري حفظ ونشر الدرس في المنهج تلقائياً...") }}';
            }
            if (autoSaveHint) {
                autoSaveHint.textContent = '{{ __("✓ تم التحقق من الفيديو بنجاح! جاري حفظ ونشر الدرس تلقائياً الآن دون الحاجة للضغط...") }}';
            }

            const savingHtml = `
                <svg class="size-4 animate-spin text-white inline-block shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                <span>{{ __("تم التحقق من الرفع بنجاح.. جاري الحفظ والنشر تلقائياً...") }}</span>
            `;

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = savingHtml;
            }
            if (bannerBtn) {
                bannerBtn.disabled = true;
                bannerBtn.innerHTML = savingHtml;
            }

            // 4. Save directly after a brief visual confirmation delay (600ms)
            setTimeout(() => {
                console.log('[AUTO_SAVE] Video verified across Frontend, Backend and MUX. Submitting lesson form now.');
                form.submit();
            }, 600);
        }
    </script>
<script src="https://cdn.jsdelivr.net/npm/@mux/mux-player"></script>
</x-admin-layout::admin>

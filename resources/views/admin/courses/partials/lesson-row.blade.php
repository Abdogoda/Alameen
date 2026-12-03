<div class="p-3 sm:p-3.5 bg-white dark:bg-slate-800 border border-[#DEE8F7] dark:border-slate-700 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 shadow-2xs hover:border-[#0B2A8F]/40 transition-colors">
    <div class="flex items-start sm:items-center gap-3 min-w-0">
        {{-- Video Selection Checkbox --}}
        <label class="flex items-center cursor-pointer shrink-0 mt-1 sm:mt-0" title="{{ __('تحديد هذا الدرس للعمليات الجماعية') }}">
            <input 
                type="checkbox" 
                class="video-select-checkbox size-4 rounded border-slate-300 text-[#012383] focus:ring-[#012383] cursor-pointer" 
                value="{{ $video->id }}" 
                data-level-id="{{ $levelIdAttr }}" 
                onchange="handleVideoSelectionChange()" 
            />
        </label>

        <div class="size-8 rounded-lg bg-[#EAF1FB] dark:bg-slate-700 flex items-center justify-center shrink-0 text-[#0B2A8F] dark:text-blue-400 mt-0.5 sm:mt-0">
            <svg class="size-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z"/></svg>
        </div>
        <div class="text-right min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h5 class="font-bold text-xs sm:text-sm text-[#012383] dark:text-slate-100">
                    {{ $video->title_ar }}
                </h5>
                
                {{-- Source Badge (MUX / Link / etc.) --}}
                @if($video->video_source === 'local')
                    <span class="px-2 py-0.2 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-400 text-[10px] font-bold border border-indigo-200 dark:border-indigo-800 flex items-center gap-1">
                        <span class="size-1.5 rounded-full bg-indigo-500"></span> {{ __('سيرفر محلي') }}
                    </span>
                @elseif($video->video_source === 'mux' || !empty($video->mux_playback_id))
                    <span class="px-2 py-0.2 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-[10px] font-bold border border-emerald-200 dark:border-emerald-800 flex items-center gap-1">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span> MUX Video
                    </span>
                @elseif($video->video_source === 'youtube')
                    <span class="px-2 py-0.2 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold border border-rose-200">YouTube</span>
                @elseif($video->video_source === 'vimeo')
                    <span class="px-2 py-0.2 rounded-md bg-sky-50 text-sky-700 text-[10px] font-bold border border-sky-200">Vimeo</span>
                @elseif($video->video_source === 'bunny' || !empty($video->bunny_video_id))
                    <span class="px-2 py-0.2 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold border border-amber-200">Bunny Stream</span>
                @else
                    <span class="px-2 py-0.2 rounded-md bg-blue-50 text-blue-700 text-[10px] font-bold border border-blue-200">{{ __('رابط مباشر') }}</span>
                @endif

                {{-- Required Completion Percentage Badge --}}
                <span class="px-2 py-0.2 rounded-md bg-blue-50/80 dark:bg-slate-700 text-[#012383] dark:text-blue-300 text-[10px] font-bold border border-blue-200/60 dark:border-slate-600" title="{{ __('نسبة إكمال المشاهدة المطلوبة لاجتياز الدرس') }}">
                    {{ __('مشاهدة مطلوبة: :pct%', ['pct' => $video->min_completion_percentage]) }}
                </span>

                @if($video->is_free_preview)
                    <span class="px-1.5 py-0.2 rounded-md bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 text-[10px] font-bold">{{ __('معاينة مجانية') }}</span>
                @endif

                {{-- Publish Status Badge --}}
                @if($video->is_published)
                    <span class="px-2 py-0.2 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-[10px] font-bold border border-emerald-200 dark:border-emerald-800 flex items-center gap-1">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span> {{ __('منشور للطلاب') }}
                    </span>
                @else
                    <span class="px-2 py-0.2 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 text-[10px] font-bold border border-amber-200 dark:border-amber-800 flex items-center gap-1">
                        <span class="size-1.5 rounded-full bg-amber-500"></span> {{ __('مسودة مخفية') }}
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 flex-wrap">
                <span>{{ __(':min دقيقة', ['min' => $video->duration_minutes]) }}</span>
                @if($video->clinicalTask)
                    <span>•</span>
                    <span class="text-purple-700 dark:text-purple-400 font-medium">
                        {{ $video->clinicalTask->title_ar }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Lesson Action Buttons --}}
    <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
        {{-- Universal Preview Button (MUX or any source) --}}
        @php
            $hasPlayback = ! empty($video->effective_playback_url) || ! empty($video->mux_playback_id);
            $muxTokenService = $muxTokenService ?? app(\App\Services\Video\MuxTokenService::class);
            $isMuxSigningConfigured = $isMuxSigningConfigured ?? $muxTokenService->isConfigured();
            $lessonPlaybackToken = ($isMuxSigningConfigured && !empty($video->mux_playback_id)) ? $muxTokenService->generatePlaybackToken($video->mux_playback_id) : '';
            $lessonStoryboardToken = ($isMuxSigningConfigured && !empty($video->mux_playback_id)) ? $muxTokenService->generateStoryboardToken($video->mux_playback_id) : '';
        @endphp
        @if($hasPlayback)
            <button 
                type="button" 
                data-preview-title="{{ $video->title_ar }}"
                data-preview-source="{{ $video->video_source }}"
                data-preview-url="{{ $video->effective_playback_url }}"
                data-preview-mux="{{ $video->mux_playback_id }}"
                data-preview-token="{{ $lessonPlaybackToken }}"
                data-preview-storyboard="{{ $lessonStoryboardToken }}"
                onclick="handleVideoPreviewClick(this)"
                class="lesson-preview-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all duration-150 flex items-center gap-1.5 shadow-2xs hover:shadow-xs active:scale-95 cursor-pointer shrink-0"
                title="{{ __('تشغيل ومعاينة الدرس') }}"
            >
                <svg class="size-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                <span class="font-bold">{{ __('تشغيل ↗') }}</span>
            </button>
        @else
            <span 
                class="px-3.5 py-1.5 rounded-xl text-xs font-bold flex items-center gap-1.5 shrink-0 opacity-40 cursor-not-allowed select-none bg-slate-100 dark:bg-slate-700 text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-slate-600"
                title="{{ __('لا يوجد فيديو مرفوع لهذا الدرس بعد') }}"
            >
                <svg class="size-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                <span class="font-bold">{{ __('لا فيديو') }}</span>
            </span>
        @endif

        {{-- Quick Publish Toggle Button --}}
        <form action="{{ route('admin.courses.videos.toggle-publish', [$course, $video]) }}" method="POST" class="inline">
            @csrf
            <button 
                type="submit" 
                class="p-1.5 rounded-lg transition-colors cursor-pointer {{ $video->is_published ? 'text-emerald-600 hover:text-amber-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' : 'text-amber-600 hover:text-emerald-600 hover:bg-amber-50 dark:hover:bg-amber-950/40' }}" 
                title="{{ $video->is_published ? __('إلغاء نشر هذا الدرس (إخفاؤه عن الطلاب)') : __('نشر هذا الدرس للطلاب') }}"
            >
                @if($video->is_published)
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                @else
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                @endif
            </button>
        </form>

        {{-- Quick Single Video Settings Button --}}
        <button 
            type="button" 
            onclick="openSingleVideoSettingsModal({{ $video->id }}, '{{ addslashes($video->title_ar) }}', {{ $video->min_completion_percentage }}, {{ $video->is_free_preview ? 1 : 0 }}, {{ $video->level_id ?? 'null' }}, {{ $video->is_published ? 1 : 0 }})" 
            class="p-1.5 text-slate-400 hover:text-[#012383] dark:hover:text-blue-400 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer" 
            title="{{ __('إعدادات هذا الدرس') }}"
        >
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>

        {{-- MUX Re-sync & Security Enforcement Button --}}
        @if(!empty($video->mux_asset_id))
            <form action="{{ route('admin.courses.videos.mux.sync', [$course, $video]) }}" method="POST" class="inline">
                @csrf
                <button 
                    type="submit" 
                    class="p-1.5 text-slate-400 hover:text-emerald-600 dark:hover:text-emerald-400 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors cursor-pointer" 
                    title="{{ __('مزامنة وتأمين الفيديو مع MUX (توليد معرف مشفر وتحديث المدة)') }}"
                >
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </button>
            </form>
        @endif

        {{-- Edit Lesson Dedicated Page Link --}}
        <a 
            href="{{ route('admin.courses.videos.edit', [$course, $video]) }}" 
            class="p-1.5 text-slate-400 hover:text-[#012383] dark:hover:text-white rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer" 
            title="{{ __('تعديل بيانات وفيديو الدرس') }}"
        >
            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
        </a>

        {{-- Delete Lesson Form --}}
        <form 
            action="{{ route('admin.courses.videos.destroy', [$course, $video]) }}" 
            method="POST" 
            data-confirm="{{ __('هل أنت متأكد من رغبتك في حذف هذا الدرس نهائياً؟') }}"
            data-confirm-title="{{ __('حذف الدرس') }}"
            data-confirm-btn="{{ __('نعم، احذف الدرس') }}"
            data-confirm-password="true"
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer" title="{{ __('حذف الدرس') }}">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </form>
    </div>
</div>

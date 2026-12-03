@php
    $isActive = isset($video) && $lVideo->id === $video->id;
    $isCompleted = in_array($lVideo->id, $curriculumStatus['completed_video_ids'] ?? [], true);
    $isAccessible = in_array($lVideo->id, $curriculumStatus['accessible_video_ids'] ?? [], true);
@endphp
<a 
    href="{{ route('lessons.show', [$course->slug, $lVideo->slug]) }}"
    @if(! $isAccessible) title="{{ __('مغلق حتى إكمال الدرس الحالي') }}" @endif
    class="rounded-xl p-2.5 flex flex-col gap-1 w-full text-start shrink-0 transition-all {{ $isActive ? 'bg-[#012383] dark:bg-blue-600 text-white shadow-xs' : ($isAccessible ? ($isCompleted ? 'bg-emerald-50/70 hover:bg-emerald-100/70 dark:bg-emerald-950/30 dark:hover:bg-emerald-950/50 text-slate-800 dark:text-emerald-200 border border-emerald-200/60 dark:border-emerald-800/50' : 'bg-[#FAFCFF] hover:bg-[#EAF1FB] dark:bg-slate-800/60 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-[#DEE8F7]/70 dark:border-slate-700/60') : 'bg-slate-100/70 hover:bg-slate-200/70 dark:bg-slate-800/30 dark:hover:bg-slate-800/50 text-slate-400 dark:text-slate-500 border border-slate-200/50 dark:border-slate-800/40') }}"
>
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 flex-1 min-w-0">
            @if($isCompleted && ! $isActive)
                <svg class="size-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            @elseif(! $isAccessible && ! $isActive)
                <svg class="size-3 text-slate-400 dark:text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            @endif
            <p class="font-['Cairo'] font-bold text-xs leading-snug {{ $isActive ? 'text-white' : ($isAccessible ? ($isCompleted ? 'text-emerald-950 dark:text-emerald-200' : 'text-[#012383] dark:text-white') : 'text-slate-400 dark:text-slate-500') }} truncate">
                {{ $lVideo->title_ar }}
            </p>
        </div>
        @if($isActive)
            <span class="text-[9.5px] bg-white/20 text-white px-2 py-0.5 rounded-full font-bold shrink-0">{{ __('الدرس الحالي') }}</span>
        @elseif($isCompleted)
            <span class="text-[9.5px] bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 px-2 py-0.5 rounded-full font-bold shrink-0">{{ __('مكتمل') }}</span>
        @elseif(! $isAccessible)
            <span class="text-[9.5px] bg-slate-200 dark:bg-slate-700/80 text-slate-600 dark:text-slate-400 px-2 py-0.5 rounded-full font-bold shrink-0">{{ __('مغلق') }}</span>
        @elseif($lVideo->is_free_preview)
            <span class="text-[9.5px] bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 px-2 py-0.5 rounded-full font-bold shrink-0">{{ __('معاينة مجانية') }}</span>
        @endif
    </div>
    <div class="flex items-center gap-2 text-[10px] {{ $isActive ? 'text-blue-100' : ($isAccessible ? 'text-slate-400 dark:text-slate-400' : 'text-slate-400 dark:text-slate-500') }}">
        <span>{{ __(':min دقيقة', ['min' => $lVideo->duration_minutes]) }}</span>
        @if($lVideo->clinicalTask)
            <span>•</span>
            <span>{{ __('مهمة تدريبية') }}</span>
        @endif
        @if($isCompleted && ! $isActive)
            <span>•</span>
            <span class="text-emerald-600 dark:text-emerald-400 font-medium">{{ __('يمكنك مراجعته') }}</span>
        @endif
    </div>
</a>

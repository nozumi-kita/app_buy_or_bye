@php
    $buttonClasses =
        'bg-secondary enabled:cursor-pointer enabled:hover:bg-secondary-hover text-fg-on-emphasis rounded-md px-3 py-1 disabled:cursor-not-allowed disabled:opacity-50';
@endphp
<div class="flex justify-center gap-2 items-center">
    <button
        class="{{ $buttonClasses }}"
        type="button"
        data-prev
        aria-label="過去の月を表示"
    >←</button>
    <p class="w-[12em] text-center" data-period></p>
    <button
        class="{{ $buttonClasses }}"
        type="button"
        data-next
        aria-label="新しい月を表示"
    >→</button>
</div>

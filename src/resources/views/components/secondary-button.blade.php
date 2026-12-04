<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-sm min-h-[40px] px-md py-sm rounded-md font-label text-label-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change ease-state-change bg-surface-container-lowest text-on-surface border border-outline hover:bg-surface-container-low focus-visible:ring-brand-orange']) }}>
    {{ $slot }}
</button>

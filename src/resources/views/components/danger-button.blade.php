<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-sm min-h-[40px] px-md py-sm rounded-md font-label text-label-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change ease-state-change bg-danger text-on-danger hover:bg-red-700 focus-visible:ring-danger']) }}>
    {{ $slot }}
</button>

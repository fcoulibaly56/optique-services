@props(['eyebrow', 'title', 'updated'])

<section class="bg-[#fbf8f6]">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16 lg:py-20">
        <a href="{{ route('home') }}" class="mb-6 inline-flex items-center gap-2 text-xs font-semibold text-optique-gray transition hover:text-optique-red"><span aria-hidden="true">←</span> Accueil</a>
        <p class="text-xs font-bold uppercase tracking-[.2em] text-optique-red">{{ $eyebrow }}</p>
        <h1 class="mt-3 font-serif text-4xl leading-tight tracking-[-.03em] text-optique-text sm:text-5xl">{{ $title }}</h1>
        <p class="mt-3 text-sm text-optique-gray">Dernière mise à jour : {{ $updated }}</p>

        <div class="mt-10 space-y-8 text-[15px] leading-7 text-optique-text
                    [&_h2]:font-serif [&_h2]:text-2xl [&_h2]:text-optique-text [&_h2]:mb-3
                    [&_p]:text-optique-gray [&_li]:text-optique-gray
                    [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1
                    [&_a]:text-optique-red [&_a]:underline [&_a]:underline-offset-2">
            {{ $slot }}
        </div>
    </div>
</section>

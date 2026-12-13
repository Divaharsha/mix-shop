<template>
    <div class="container-page py-12">
        <div class="grid grid-cols-[minmax(0,1fr)] items-center gap-10 lg:grid-cols-[minmax(0,1fr)_380px]">
            <div>
                <h1 class="section-title">{{ $t('about.title') }}</h1>
                <p class="mt-5 text-lg text-stone-700">{{ $t('about.lead') }}</p>
                <p class="mt-4 text-stone-600">{{ $t('about.p1') }}</p>
                <p class="mt-4 text-stone-600">{{ $t('about.p2') }}</p>
                <ul class="mt-8 flex flex-wrap gap-2">
                    <li v-for="(v, i) in $tm('about.values')" :key="i" class="rounded-full bg-leaf-50 px-4 py-1.5 text-sm font-semibold text-leaf-700">{{ $rt(v) }}</li>
                </ul>
                <RouterLink :to="{ name: 'shop' }" class="btn-primary mt-8">{{ $t('home.shopNow') }}</RouterLink>
            </div>
            <img src="/images/logo-full.png" alt="Mathi — SHG product, Tamil Nadu, India" class="w-full rounded-2xl bg-white p-4 shadow-sm" />
        </div>
    </div>
</template>

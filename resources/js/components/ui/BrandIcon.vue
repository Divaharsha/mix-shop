<script setup>
/** Full-colour logos of the social networks (24×24). */
defineProps({
    name: { type: String, required: true }, // instagram | youtube | facebook | linkedin | x | whatsapp
    size: { type: [Number, String], default: 24 },
});
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <template v-if="name === 'instagram'">
            <defs>
                <linearGradient id="ig-grad" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0" stop-color="#feda75" />
                    <stop offset=".35" stop-color="#fa7e1e" />
                    <stop offset=".6" stop-color="#d62976" />
                    <stop offset=".85" stop-color="#962fbf" />
                    <stop offset="1" stop-color="#4f5bd5" />
                </linearGradient>
            </defs>
            <rect x="2.5" y="2.5" width="19" height="19" rx="5.5" fill="none" stroke="url(#ig-grad)" stroke-width="2.2" />
            <circle cx="12" cy="12" r="4.3" fill="none" stroke="url(#ig-grad)" stroke-width="2.2" />
            <circle cx="17.4" cy="6.6" r="1.35" fill="#d62976" />
        </template>
        <template v-else-if="name === 'youtube'">
            <rect x="1.5" y="5" width="21" height="14.5" rx="4" fill="#ff0000" />
            <path d="M10 9v6.5l5.6-3.25z" fill="#fff" />
        </template>
        <template v-else-if="name === 'facebook'">
            <circle cx="12" cy="12" r="10.5" fill="#1877f2" />
            <path d="M13.3 22.4v-7.3h2.4l.4-2.8h-2.8v-1.8c0-.8.2-1.4 1.4-1.4h1.5V6.6c-.3 0-1.1-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v2.2H8.2v2.8h2.4v7.3z" fill="#fff" />
        </template>
        <template v-else-if="name === 'linkedin'">
            <rect x="2" y="2" width="20" height="20" rx="3" fill="#0a66c2" />
            <path d="M6.2 9.6h2.6v8.2H6.2zM7.5 5.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zM10.5 9.6H13v1.1h.1c.4-.7 1.2-1.4 2.6-1.4 2.7 0 3.2 1.8 3.2 4.1v4.4h-2.6v-3.9c0-.9 0-2.1-1.3-2.1s-1.5 1-1.5 2v4h-2.6z" fill="#fff" />
        </template>
        <template v-else-if="name === 'x'">
            <rect x="2" y="2" width="20" height="20" rx="4" fill="#111" />
            <path d="M6.3 6h3.4l2.7 3.8L15.7 6h1.8l-4.3 4.9L18 18h-3.4l-3-4.2L7.9 18H6.1l4.6-5.2z" fill="#fff" />
        </template>
        <template v-else-if="name === 'whatsapp'">
            <path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z" fill="#25d366" />
            <path
                d="M17.3 14.6c-.3-.1-1.7-.8-1.9-.9-.3-.1-.4-.1-.6.1l-.9 1.1c-.2.2-.3.2-.6.1-.3-.1-1.2-.4-2.2-1.4-.8-.7-1.4-1.6-1.5-1.9-.2-.3 0-.4.1-.6l.4-.5.3-.5c.1-.2 0-.3 0-.5l-.9-2c-.2-.5-.5-.5-.6-.5h-.5c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 5 4.3 2.5 1 3 .8 3.5.7.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3z"
                fill="#fff"
            />
        </template>
    </svg>
</template>

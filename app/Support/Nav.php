<?php

namespace App\Support;

class Nav
{
    /** Main navigation (route name, label, site-icon key). */
    public static function links(): array
    {
        return [
            ['route' => 'home', 'label' => 'Home', 'icon' => 'home'],
            ['route' => 'about', 'label' => 'Tentang Kami', 'icon' => 'about'],
            ['route' => 'services.index', 'label' => 'Layanan', 'icon' => 'services'],
            ['route' => 'team.index', 'label' => 'Tim Profesional', 'icon' => 'team'],
            ['route' => 'articles.index', 'label' => 'Artikel', 'icon' => 'articles'],
            ['route' => 'reviews.index', 'label' => 'Ulasan', 'icon' => 'reviews'],
            ['route' => 'contact', 'label' => 'Kontak', 'icon' => 'contact'],
        ];
    }

    /** Whether a nav item is the current section (e.g. /layanan/x → Layanan). */
    public static function active(string $route): bool
    {
        if ($route === 'home') {
            return request()->routeIs('home');
        }
        $base = str_contains($route, '.') ? strstr($route, '.', true) : $route;

        return request()->routeIs($route) || request()->routeIs($base.'.*');
    }

    /**
     * Central icon registry for the site chrome. To use GROWTHEDUH's own
     * icons later, change the Lucide names here (or point to custom SVGs).
     */
    public static function icon(string $key): string
    {
        return [
            'home' => 'house',
            'about' => 'user-round',
            'services' => 'hand-heart',
            'team' => 'users',
            'articles' => 'book-open',
            'reviews' => 'message-square-quote',
            'contact' => 'mail',
            'send' => 'send',
            'location' => 'map-pin',
            'check' => 'circle-check',
            'format' => 'monitor-smartphone',
            'ages' => 'baby',
            'rating' => 'star',
            'privacy' => 'shield-check',
        ][$key] ?? 'leaf';
    }

    /** Icons an admin can choose for a service (stored in services.icon). */
    public static function serviceIcons(): array
    {
        return [
            'message-circle-heart' => 'Percakapan',
            'users' => 'Keluarga / Kelompok',
            'sprout' => 'Tumbuh kembang',
            'clipboard-check' => 'Asesmen',
            'monitor-smartphone' => 'Online / Offline',
            'briefcase' => 'Organisasi / HRD',
            'heart-handshake' => 'Pendampingan',
            'hand-heart' => 'Kepedulian',
            'brain' => 'Psikologi',
            'graduation-cap' => 'Pendidikan',
            'compass' => 'Karir / Arah',
            'puzzle' => 'Kebutuhan khusus',
            'leaf' => 'Pengembangan diri',
        ];
    }
}

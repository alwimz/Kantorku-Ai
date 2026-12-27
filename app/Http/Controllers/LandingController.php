<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\BrandSettingsService;
use App\Support\Floor2ContentCatalog;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(BrandSettingsService $brandService): View
    {
        $brandSettings = $brandService->get(auth()->user());
        $stylesByType = Floor2ContentCatalog::stylesByType();

        $totalStyles = collect($stylesByType)
            ->flatMap(fn (array $styles): array => array_keys($styles))
            ->reject(fn (string $key): bool => $key === 'auto')
            ->unique()
            ->count();

        $completedFloor2Count = Schema::hasTable('projects')
            ? Project::query()->where('floor', 2)->where('status', ProjectStatus::Completed)->count()
            : 0;

        $featuredStyles = [];
        foreach (['animation_2d_code', 'animation_3d_code', 'video_ugc', 'image_design'] as $type) {
            foreach (($stylesByType[$type] ?? []) as $key => $meta) {
                if ($key === 'auto') {
                    continue;
                }
                $featuredStyles[] = [
                    'key' => $key,
                    'type' => Floor2ContentCatalog::shortContentLabel($type),
                    'type_key' => $type,
                    'label' => $meta['label'],
                    'guide' => $meta['guide'],
                ];
            }
        }

        return view('landing.index', [
            'brandSettings' => $brandSettings,
            'totalStyles' => $totalStyles,
            'completedFloor2Count' => max(120, $completedFloor2Count),
            'featuredStyles' => array_slice($featuredStyles, 0, 24),
            'showcaseVideos' => [
                [
                    'id' => 'drama-2d',
                    'category' => 'cerita',
                    'badge' => 'Cerita Dunia 2D',
                    'title' => 'Diam-Diam Pulang Tangan Kosong Demi Keluarga',
                    'desc' => 'Animasi 2D HTML/SVG multi-adegan, suara natural Indonesia & subtitle karaoke otomatis.',
                    'mp4' => '/landing/demo-drama-2d.mp4',
                    'poster' => '/landing/poster-drama-2d.jpg',
                    'stats' => '80+ dtk • IG Reels & YT Shorts',
                ],
                [
                    'id' => 'peta-sejarah',
                    'category' => 'peta',
                    'badge' => 'Atlas Geo 2D',
                    'title' => 'Kenapa Jalan Pantura Jawa Dibangun Anyer–Panarukan?',
                    'desc' => 'Kamera terbang di atas peta geografi, jalur batas merah animasi & riset sejarah otomatis.',
                    'mp4' => '/landing/demo-peta-sejarah.mp4',
                    'poster' => '/landing/poster-peta-sejarah.jpg',
                    'stats' => '84+ dtk • Edukasi Viral Peta',
                ],
                [
                    'id' => 'anatomi-3d',
                    'category' => '3d',
                    'badge' => 'Anatomi Medis 3D',
                    'title' => 'Kenapa Gatal Melingkar di Kulit Makin Melebar?',
                    'desc' => 'Simulasi penampang jaringan 3D Three.js kode langsung tanpa Blender & tanpa kuota gambar.',
                    'mp4' => '/landing/demo-anatomi-3d.mp4',
                    'poster' => '/landing/poster-anatomi-3d.jpg',
                    'stats' => 'Cuplikan 3D PBR • Tanpa API Gambar',
                ],
            ],
        ]);
    }
}

<?php

namespace App\Modules\PublicPortal\Http\Controllers;

use App\Modules\Core\Models\Setting;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Services\QuotaPolicyService;
use App\Modules\PublicPortal\Models\Announcement;
use App\Modules\Retail\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PortalController
{
    public function home(): View
    {
        return view('public.home', [
            'announcements' => Announcement::published()->latest('published_at')->limit(3)->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->limit(8)->get(),
            'settings' => $this->settings(),
        ]);
    }

    public function profilePage(): View
    {
        return view('public.profile', ['settings' => $this->settings()]);
    }

    public function services(): View
    {
        return view('public.services', ['settings' => $this->settings()]);
    }

    public function market(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->where('is_active', true)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('public.market', compact('products', 'search') + ['settings' => $this->settings()]);
    }

    public function lpg(QuotaPolicyService $policies): View
    {
        return view('public.lpg', [
            'products' => LpgProduct::query()->where('is_active', true)->get(),
            'policy' => $policies->activeOn(),
            'settings' => $this->settings(),
        ]);
    }

    public function fertilizer(): View
    {
        return view('public.fertilizer', [
            'fertilizers' => Fertilizer::query()->where('is_active', true)->get(),
            'settings' => $this->settings(),
        ]);
    }

    public function announcements(): View
    {
        return view('public.announcements', [
            'announcements' => Announcement::published()->latest('published_at')->paginate(10),
            'settings' => $this->settings(),
        ]);
    }

    public function announcement(Announcement $announcement): View
    {
        abort_unless($announcement->is_published && $announcement->published_at !== null, 404);

        return view('public.announcement', ['announcement' => $announcement, 'settings' => $this->settings()]);
    }

    public function contact(): View
    {
        return view('public.contact', ['settings' => $this->settings()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        return [
            'address' => Setting::query()->where('group', 'organisasi')->where('key', 'alamat')->value('value'),
            'phone' => Setting::query()->where('group', 'organisasi')->where('key', 'telepon')->value('value'),
            'legal' => Setting::query()->where('group', 'organisasi')->where('key', 'nomor_badan_hukum')->value('value'),
        ];
    }
}

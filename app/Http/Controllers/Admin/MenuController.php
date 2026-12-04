<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminMenuRequest;
use App\Support\AdminMenuCatalog;
use App\Support\AdminMenuStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    public function edit(AdminMenuStore $store): View
    {
        return view('admin.menu.edit', [
            'title' => 'سفارشی‌سازی منو',
            'tree' => $store->tree(),
            'catalog' => AdminMenuCatalog::keyed(),
            'available' => $store->availableItems(),
        ]);
    }

    public function update(UpdateAdminMenuRequest $request, AdminMenuStore $store): RedirectResponse
    {
        $tree = $request->validated('tree');
        if (is_string($tree)) {
            $decoded = json_decode($tree, true);
            $tree = is_array($decoded) ? $decoded : [];
        }

        $store->save(is_array($tree) ? $tree : []);

        return redirect()
            ->route('admin.menu.edit')
            ->with('status', 'منو ذخیره شد.');
    }

    public function reset(AdminMenuStore $store): RedirectResponse
    {
        if (Storage::disk('local')->exists(AdminMenuStore::PATH)) {
            Storage::disk('local')->delete(AdminMenuStore::PATH);
        }

        return redirect()
            ->route('admin.menu.edit')
            ->with('status', 'منو به حالت پیش‌فرض برگشت.');
    }
}
